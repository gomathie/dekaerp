<?php

namespace Systems365\Sale\Services\BooksSync;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Systems365\Sale\Models\BooksConnection;

/**
 * Every call DEKA makes to Zoho Books.
 *
 * Hosts: only the ones in HOSTS. The data centre arrives from Zoho as a
 * short code ("us", "eu", ...) and is looked up here; no address is ever
 * taken from a request or from stored data, so a tampered callback cannot
 * point the server at another host (SSRF).
 *
 * Secrets: the client secret, the refresh token and the access token are
 * never put in an exception message, a log line or Sentry. Errors keep
 * Zoho's own short message only.
 */
class ZohoBooksClient
{
    /**
     * Data centre => [sign-in host, API host].
     */
    public const HOSTS = [
        'us' => ['https://accounts.zoho.com', 'https://www.zohoapis.com'],
        'eu' => ['https://accounts.zoho.eu', 'https://www.zohoapis.eu'],
        'in' => ['https://accounts.zoho.in', 'https://www.zohoapis.in'],
        'au' => ['https://accounts.zoho.com.au', 'https://www.zohoapis.com.au'],
        'jp' => ['https://accounts.zoho.jp', 'https://www.zohoapis.jp'],
        'ca' => ['https://accounts.zohocloud.ca', 'https://www.zohoapis.ca'],
        'sa' => ['https://accounts.zoho.sa', 'https://www.zohoapis.sa'],
    ];

    public const SCOPE = 'ZohoBooks.contacts.ALL,ZohoBooks.invoices.ALL,ZohoBooks.customerpayments.ALL,ZohoBooks.expenses.ALL,ZohoBooks.settings.READ,ZohoBooks.accountants.READ,ZohoBooks.banking.READ';

    protected ?BooksConnection $connection = null;

    public static function configured(): bool
    {
        return filled(config('services.zoho_books.client_id')) && filled(config('services.zoho_books.client_secret'));
    }

    public static function dataCentre(?string $location): string
    {
        $location = mb_strtolower(trim((string) $location));

        return isset(self::HOSTS[$location]) ? $location : 'us';
    }

    /**
     * Where the administrator signs in to Zoho. Every data centre accepts
     * the .com address and answers with the account's own.
     */
    public function authorizeUrl(string $state, string $redirectUri): string
    {
        return self::HOSTS['us'][0].'/oauth/v2/auth?'.http_build_query([
            'scope'         => self::SCOPE,
            'client_id'     => config('services.zoho_books.client_id'),
            'response_type' => 'code',
            'access_type'   => 'offline',
            'prompt'        => 'consent',
            'redirect_uri'  => $redirectUri,
            'state'         => $state,
        ]);
    }

    /**
     * Trade the one-time code for tokens.
     *
     * @return array{refresh_token: string, access_token: string, expires_at: int, location: string}
     */
    public function exchangeCode(string $code, ?string $location, string $redirectUri): array
    {
        $location = self::dataCentre($location);

        $data = $this->token($location, [
            'grant_type'   => 'authorization_code',
            'code'         => $code,
            'redirect_uri' => $redirectUri,
        ]);

        if (blank($data['refresh_token'] ?? null)) {
            throw BooksSyncException::person(__('sales::filament/pages/books-sync.errors.no-token'));
        }

        return [
            'refresh_token' => (string) $data['refresh_token'],
            'access_token'  => (string) $data['access_token'],
            'expires_at'    => now()->addSeconds(max(60, (int) ($data['expires_in'] ?? 3600) - 120))->getTimestamp(),
            'location'      => $location,
        ];
    }

    public function for(BooksConnection $connection): static
    {
        $client = clone $this;
        $client->connection = $connection;

        return $client;
    }

    /**
     * The organisations this sign-in can reach.
     *
     * @return array<int, array{id: string, name: string}>
     */
    public function organizations(): array
    {
        return collect($this->get('organizations', organization: false)['organizations'] ?? [])
            ->map(fn (array $row): array => ['id' => (string) $row['organization_id'], 'name' => (string) $row['name']])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function get(string $path, array $query = [], bool $organization = true): array
    {
        return $this->call('get', $path, $query, null, $organization);
    }

    /**
     * @param  array<string, mixed>|null  $body
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function post(string $path, ?array $body = null, array $query = []): array
    {
        return $this->call('post', $path, $query, $body);
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function put(string $path, array $body, array $query = []): array
    {
        return $this->call('put', $path, $query, $body);
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(string $path): array
    {
        return $this->call('delete', $path, [], null);
    }

    /**
     * Tell Zoho to forget our sign-in. Best effort: a disconnect must work
     * even when Zoho does not answer.
     */
    public function revoke(): void
    {
        $token = $this->connection?->options['refresh_token'] ?? null;

        if (blank($token)) {
            return;
        }

        try {
            Http::asForm()->timeout(10)->post($this->hosts()[0].'/oauth/v2/token/revoke', ['token' => $token]);
        } catch (ConnectionException) {
            // Nothing to do: the tokens are deleted on our side anyway.
        }
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>|null  $body
     * @return array<string, mixed>
     */
    protected function call(string $method, string $path, array $query, ?array $body, bool $organization = true): array
    {
        if ($organization) {
            $query['organization_id'] = (string) $this->connection->organization_id;
        }

        $response = $this->send($method, $path, $query, $body, $this->accessToken());

        // An access token lives an hour and can be revoked sooner: one
        // fresh token, one more try, then it is a sign-in problem.
        if ($response->status() === 401) {
            $response = $this->send($method, $path, $query, $body, $this->accessToken(refresh: true));

            if ($response->status() === 401) {
                throw new BooksSyncException(__('sales::filament/pages/books-sync.errors.sign-in'), BooksSyncException::SIGN_IN);
            }
        }

        $data = (array) ($response->json() ?? []);
        $message = mb_substr(strip_tags((string) ($data['message'] ?? '')), 0, 300);

        if ($response->status() === 429) {
            // Zoho's free plan allows about 1,000 calls a day and 100 a
            // minute (ZS-D13). A daily limit waits for tomorrow; anything
            // else for ten minutes.
            $daily = str_contains(mb_strtolower($message), 'day');

            throw new BooksSyncException(
                __('sales::filament/pages/books-sync.errors.limit'),
                BooksSyncException::LIMIT,
                $daily ? now()->addDay()->startOfDay()->addMinutes(10) : now()->addMinutes(10),
            );
        }

        if ($response->serverError()) {
            throw BooksSyncException::retry(__('sales::filament/pages/books-sync.errors.unavailable'));
        }

        if ($response->failed() || (int) ($data['code'] ?? 0) !== 0) {
            throw BooksSyncException::person($message !== '' ? $message : __('sales::filament/pages/books-sync.errors.refused'));
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>|null  $body
     */
    protected function send(string $method, string $path, array $query, ?array $body, string $token): Response
    {
        $url = $this->hosts()[1].'/books/v3/'.ltrim($path, '/').($query === [] ? '' : '?'.http_build_query($query));

        $request = Http::timeout(20)
            ->acceptJson()
            ->withHeaders(['Authorization' => 'Zoho-oauthtoken '.$token]);

        try {
            return match ($method) {
                'get'    => $request->get($url),
                'delete' => $request->delete($url),
                'put'    => $request->put($url, $body ?? []),
                default  => $body === null ? $request->send('POST', $url) : $request->post($url, $body),
            };
        } catch (ConnectionException) {
            throw BooksSyncException::retry(__('sales::filament/pages/books-sync.errors.unavailable'));
        }
    }

    protected function accessToken(bool $refresh = false): string
    {
        $options = (array) $this->connection->options;

        if (! $refresh && filled($options['access_token'] ?? null) && (int) ($options['expires_at'] ?? 0) > now()->getTimestamp()) {
            return (string) $options['access_token'];
        }

        if (blank($options['refresh_token'] ?? null)) {
            throw new BooksSyncException(__('sales::filament/pages/books-sync.errors.sign-in'), BooksSyncException::SIGN_IN);
        }

        $data = $this->token(self::dataCentre($options['location'] ?? null), [
            'grant_type'    => 'refresh_token',
            'refresh_token' => $options['refresh_token'],
        ]);

        $options['access_token'] = (string) $data['access_token'];
        $options['expires_at'] = now()->addSeconds(max(60, (int) ($data['expires_in'] ?? 3600) - 120))->getTimestamp();

        $this->connection->forceFill(['options' => $options])->save();

        return $options['access_token'];
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    protected function token(string $location, array $fields): array
    {
        try {
            $response = Http::asForm()->timeout(20)->post(self::HOSTS[$location][0].'/oauth/v2/token', $fields + [
                'client_id'     => config('services.zoho_books.client_id'),
                'client_secret' => config('services.zoho_books.client_secret'),
            ]);
        } catch (ConnectionException) {
            throw BooksSyncException::retry(__('sales::filament/pages/books-sync.errors.unavailable'));
        }

        if ($response->serverError()) {
            throw BooksSyncException::retry(__('sales::filament/pages/books-sync.errors.unavailable'));
        }

        $data = (array) ($response->json() ?? []);

        // Zoho answers 200 with {"error": "invalid_code"} when a code or a
        // refresh token is no longer good.
        if ($response->failed() || blank($data['access_token'] ?? null)) {
            throw new BooksSyncException(__('sales::filament/pages/books-sync.errors.sign-in'), BooksSyncException::SIGN_IN);
        }

        return $data;
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function hosts(): array
    {
        return self::HOSTS[self::dataCentre($this->connection?->options['location'] ?? null)];
    }
}
