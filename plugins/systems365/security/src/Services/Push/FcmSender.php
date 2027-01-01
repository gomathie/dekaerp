<?php

namespace Systems365\Security\Services\Push;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Sends one alert to one phone through FCM HTTP v1 (2026-12-31).
 *
 * The service account comes only from `services.fcm.service_account`
 * (FCM_SERVICE_ACCOUNT_JSON). The OAuth token is cached encrypted and
 * never logged; neither is the phone's address or the message. Errors
 * carry a fixed reason only, never Google's reply, which can echo the
 * address back.
 *
 * Both hosts are fixed: the token URI in the JSON is ignored, so a
 * tampered service account cannot make the server call another address.
 */
class FcmSender
{
    public const SENT = 'sent';

    public const UNREGISTERED = 'unregistered';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const SEND_URL = 'https://fcm.googleapis.com/v1/projects/%s/messages:send';

    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    private const CACHE_KEY = 'security.push.fcm-token';

    public function isConfigured(): bool
    {
        return $this->account() !== null;
    }

    /**
     * @param  array{type: string, id: string}  $data
     * @return self::SENT|self::UNREGISTERED
     */
    public function send(string $address, string $title, string $body, array $data): string
    {
        $account = $this->account() ?? throw new RuntimeException('Push is not configured.');

        $response = Http::withToken($this->accessToken($account))
            ->timeout(10)
            ->withoutRedirecting()
            ->post(sprintf(self::SEND_URL, $account['project_id']), [
                'message' => [
                    'token'        => $address,
                    'notification' => ['title' => $title, 'body' => $body],
                    'data'         => $data,
                ],
            ]);

        if ($response->successful()) {
            return self::SENT;
        }

        // FCM says the address is gone (app removed, token rotated): the
        // caller deletes the device so it is never tried again.
        $codes = collect($response->json('error.details') ?? [])->pluck('errorCode')->filter()->all();

        if ($response->status() === 404 || in_array('UNREGISTERED', $codes, true)) {
            return self::UNREGISTERED;
        }

        if ($response->status() === 401) {
            Cache::forget(self::CACHE_KEY);
        }

        throw new RuntimeException('FCM refused the message (HTTP '.$response->status().').');
    }

    /**
     * @param  array{client_email: string, private_key: string, project_id: string}  $account
     */
    protected function accessToken(array $account): string
    {
        $cached = Cache::get(self::CACHE_KEY);

        if (is_string($cached)) {
            try {
                return Crypt::decryptString($cached);
            } catch (\Throwable) {
                Cache::forget(self::CACHE_KEY);
            }
        }

        $now = time();
        $segments = [
            $this->base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])),
            $this->base64Url(json_encode([
                'iss'   => $account['client_email'],
                'scope' => self::SCOPE,
                'aud'   => self::TOKEN_URL,
                'iat'   => $now,
                'exp'   => $now + 3600,
            ])),
        ];

        $key = openssl_pkey_get_private($account['private_key']);

        if ($key === false || ! openssl_sign(implode('.', $segments), $signature, $key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('The FCM service account key cannot sign.');
        }

        $segments[] = $this->base64Url($signature);

        $response = Http::asForm()->timeout(10)->withoutRedirecting()->post(self::TOKEN_URL, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'  => implode('.', $segments),
        ]);

        $token = $response->json('access_token');

        if (! $response->successful() || ! is_string($token) || $token === '') {
            throw new RuntimeException('Google refused the FCM sign-in (HTTP '.$response->status().').');
        }

        $lifetime = max(60, min(3600, (int) $response->json('expires_in', 3600)) - 300);
        Cache::put(self::CACHE_KEY, Crypt::encryptString($token), $lifetime);

        return $token;
    }

    /**
     * @return array{client_email: string, private_key: string, project_id: string}|null
     */
    protected function account(): ?array
    {
        $raw = trim((string) config('services.fcm.service_account', ''));

        if ($raw === '') {
            return null;
        }

        if (! str_starts_with($raw, '{')) {
            $raw = (string) base64_decode($raw, true);
        }

        $json = json_decode($raw, true);

        if (! is_array($json)
            || ! is_string($json['client_email'] ?? null)
            || ! is_string($json['private_key'] ?? null)
            || ! is_string($json['project_id'] ?? null)
            // The project id goes into the URL path: letters, digits and dashes only.
            || ! preg_match('/^[a-z0-9-]{1,64}$/', $json['project_id'])) {
            return null;
        }

        return [
            'client_email' => $json['client_email'],
            'private_key'  => $json['private_key'],
            'project_id'   => $json['project_id'],
        ];
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
