<?php

namespace Systems365\Support\Services\SmsDrivers;

use Illuminate\Support\Facades\Http;
use Systems365\Support\Contracts\SmsDriver;

class Msg91SmsDriver implements SmsDriver
{
    public function send(array $options, string $to, string $message): bool
    {
        if (blank(config('services.msg91.auth_key'))) {
            return false;
        }

        $response = Http::timeout(15)->get('https://api.msg91.com/api/sendhttp.php', [
            'authkey' => config('services.msg91.auth_key'),
            // MSG91's legacy endpoint expects the country code without '+'.
            'mobiles' => ltrim($to, '+'),
            'message' => $message,
            'sender'  => config('services.msg91.sender_id'),
            'route'   => config('services.msg91.route'),
        ]);

        return $response->successful();
    }
}
