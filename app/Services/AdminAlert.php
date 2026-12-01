<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

/**
 * Tells the admin something is wrong, by email (ADMIN_REPORT_EMAIL) and SMS
 * (support phone, when Beem is configured). The same subject is sent at most
 * once an hour so a stuck system doesn't flood the inbox.
 */
class AdminAlert
{
    public function __construct(protected Sms $sms)
    {
    }

    public function send(string $subject, string $body): bool
    {
        if (! Cache::add('admin-alert:'.md5($subject), true, now()->addHour())) {
            return false;
        }

        report(new \RuntimeException("{$subject}: {$body}"));

        if ($to = config('mail.admin_report_address')) {
            Mail::raw($body, fn ($m) => $m->to($to)->subject('[WiFi] '.$subject));
        }

        if ($phone = Setting::get('support_phone')) {
            $this->sms->send($phone, "[WiFi] {$subject}: {$body}");
        }

        return true;
    }
}
