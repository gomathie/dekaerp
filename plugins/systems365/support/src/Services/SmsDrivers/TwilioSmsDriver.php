<?php

namespace Systems365\Support\Services\SmsDrivers;

use Illuminate\Support\Facades\Http;
use Systems365\Support\Contracts\SmsDriver;

class TwilioSmsDriver implements SmsDriver
{
    public function send(array $options, string $to, string $message): bool
    {
        $response = Http::timeout(15)
            ->withBasicAuth($options['account_sid'], $options['auth_token'])
            ->asForm()
            ->post('https://api.twilio.com/2010-04-01/Accounts/'.rawurlencode($options['account_sid']).'/Messages.json', [
                'To'   => $to,
                'From' => $options['sender_id'],
                'Body' => $message,
            ]);

        return $response->successful();
    }
}
