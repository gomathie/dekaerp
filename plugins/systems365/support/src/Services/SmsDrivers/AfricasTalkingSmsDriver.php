<?php

namespace Systems365\Support\Services\SmsDrivers;

use Illuminate\Support\Facades\Http;
use Systems365\Support\Contracts\SmsDriver;

class AfricasTalkingSmsDriver implements SmsDriver
{
    public function send(array $options, string $to, string $message): bool
    {
        $host = ($options['environment'] ?? 'live') === 'sandbox'
            ? 'https://api.sandbox.africastalking.com'
            : 'https://api.africastalking.com';

        $payload = [
            'username' => $options['username'],
            'to'       => $to,
            'message'  => $message,
        ];

        if (filled($options['sender_id'] ?? null)) {
            $payload['from'] = $options['sender_id'];
        }

        $response = Http::timeout(15)
            ->withHeaders(['apiKey' => $options['api_key']])
            ->asForm()
            ->post($host.'/version1/messaging', $payload);

        return $response->successful();
    }
}
