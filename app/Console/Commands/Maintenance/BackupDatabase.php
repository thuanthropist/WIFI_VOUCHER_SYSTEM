<?php

namespace App\Console\Commands\Maintenance;

use App\Services\AdminAlert;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

/**
 * Dumps the MySQL database to storage/app/backups/*.sql.gz (keeps the newest 14)
 * and copies it to BACKUP_DISK (e.g. "s3") so a dead server doesn't take the
 * revenue history with it. Alerts the admin if anything fails.
 */
class BackupDatabase extends Command
{
    protected $signature = 'backup:database {--keep=14}';

    protected $description = 'Dump the database, keep local copies and upload one off-server';

    public function handle(AdminAlert $alert): int
    {
        $db = config('database.connections.'.config('database.default'));

        if (($db['driver'] ?? null) !== 'mysql' && ($db['driver'] ?? null) !== 'mariadb') {
            $this->error('backup:database supports MySQL/MariaDB only.');

            return self::FAILURE;
        }

        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);
        $sql = "{$dir}/dump.sql";
        $gz = "{$dir}/".config('app.name', 'wifi').'-'.now()->format('Y-m-d_His').'.sql.gz';

        $result = Process::timeout(1800)
            ->env(['MYSQL_PWD' => (string) $db['password']]) // keeps the password out of the process list
            ->run([
                'mysqldump', '--single-transaction', '--quick', '--routines',
                '-h', (string) $db['host'], '-P', (string) $db['port'], '-u', (string) $db['username'],
                "--result-file={$sql}", (string) $db['database'],
            ]);

        if ($result->failed() || ! File::exists($sql)) {
            $this->error($reason = trim($result->errorOutput()) ?: 'mysqldump produced no file.');
            $alert->send('Database backup failed', $reason);

            return self::FAILURE;
        }

        $in = fopen($sql, 'rb');
        $out = gzopen($gz, 'wb6');
        while (! feof($in)) {
            gzwrite($out, fread($in, 1 << 20));
        }
        fclose($in);
        gzclose($out);
        File::delete($sql);

        $this->prune($dir, (int) $this->option('keep'));

        if ($disk = config('filesystems.backup_disk')) {
            try {
                $stream = fopen($gz, 'rb');
                Storage::disk($disk)->writeStream('backups/'.basename($gz), $stream);
                is_resource($stream) && fclose($stream);
            } catch (\Throwable $e) {
                report($e);
                $alert->send('Database backup upload failed', "Saved locally as {$gz} but upload to '{$disk}' failed: {$e->getMessage()}");

                return self::FAILURE;
            }
        } else {
            $this->warn('BACKUP_DISK is not set: backup is only on this server.');
        }

        $this->info('Backup saved: '.basename($gz));

        return self::SUCCESS;
    }

    protected function prune(string $dir, int $keep): void
    {
        collect(File::glob("{$dir}/*.sql.gz"))
            ->sortDesc()
            ->slice(max($keep, 1))
            ->each(fn ($old) => File::delete($old));
    }
}
