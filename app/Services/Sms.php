<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Sends SMS through Beem Africa (https://beem.africa). Does nothing until
 * BEEM_API_KEY / BEEM_SECRET_KEY / BEEM_SENDER_ID are set, so SMS is opt-in.
 */
class Sms
{
    public function enabled(): bool
    {
        return filled(config('services.beem.api_key'))
            && filled(config('services.beem.secret_key'))
            && filled(config('services.beem.sender_id'));
    }

    public function send(string $phone, string $message): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        $digits = preg_replace('/\D/', '', $phone);
        $to = str_starts_with($digits, '0') ? '255'.substr($digits, 1) : $digits;

        return Http::withBasicAuth(config('services.beem.api_key'), config('services.beem.secret_key'))
            ->timeout(10)
            ->post('https://apisms.beem.africa/v1/send', [
                'source_addr' => config('services.beem.sender_id'),
                'encoding' => 0,
                'schedule_time' => '',
                'message' => $message,
                'recipients' => [['recipient_id' => 1, 'dest_addr' => $to]],
            ])
            ->successful();
    }
}
