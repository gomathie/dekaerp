<?php

namespace Systems365\Support\Services\SmsDrivers;

use Illuminate\Support\Facades\Http;
use Systems365\Support\Contracts\SmsDriver;

class MnotifyBmsSmsDriver implements SmsDriver
{
    public function send(array $options, string $to, string $message): bool
    {
        $url = 'https://api.mnotify.com/api/sms/quick?'.http_build_query(['key' => $options['api_key']]);
        $response = Http::timeout(15)->post($url, [
            'recipient' => [ltrim($to, '+')],
            'sender'    => $options['sender_id'],
            'message'   => $message,
        ]);

        $body = $response->json();

        $summary = is_array($body) ? ($body['summary'] ?? []) : [];

        return $response->successful()
            && is_array($body)
            && (($body['status'] ?? null) === 'success' || (string) ($body['code'] ?? '') === '2000')
            && (int) ($summary['international_dropped'] ?? $body['international_dropped'] ?? 0) === 0;
    }
}
