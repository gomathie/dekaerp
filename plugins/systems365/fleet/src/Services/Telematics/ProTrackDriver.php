<?php

namespace Systems365\Fleet\Services\Telematics;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\Response;
use Systems365\Fleet\Exceptions\TelematicsException;
use Systems365\Fleet\Models\Vehicle;

/**
 * ProTrack365 and iTrackCare, one platform family with one connector (plan
 * 03 T4, decided 2026-12-14); each provider has its own fixed address.
 *
 * - Token: GET /api/authorization with account, Unix time and
 *   signature = md5(md5(password) + time); it lasts 2 hours and **a new
 *   token voids the old one**, so one token is shared per account (not per
 *   company) and renewed under the lock. Codes 10010-10012: the token is
 *   gone, sign in again once.
 * - Vehicles /api/device/list (imei, devicename, platenumber = plate),
 *   positions /api/track (at most 100 IMEIs a call), km per IMEI
 *   /api/device/mileage (at most 7 days a call, times on :00 or :30, end
 *   exclusive).
 * - Code 10009 is "too frequent": back off, never retry at once.
 * - HTTPS by default; plain HTTP only when the company switched it on
 *   knowingly (TQ5), see TelematicsAddress.
 */
class ProTrackDriver extends HttpDriver
{
    public const TOO_FREQUENT = 10009;

    public const TOKEN_ERRORS = [10010, 10011, 10012];

    public const MAX_IMEIS = 100;

    public const MAX_MILEAGE_DAYS = 7;

    protected const TOKEN_SECONDS = 7200;

    public function capabilities(): array
    {
        return [self::CAPABILITY_VEHICLES, self::CAPABILITY_POSITIONS, self::CAPABILITY_DISTANCE];
    }

    public function testConnection(): bool
    {
        try {
            $this->renewToken($this->cachedToken(), fn (): array => $this->signIn());
        } catch (TelematicsException $exception) {
            if ($exception->reason === TelematicsException::SIGN_IN_FAILED) {
                return false;
            }

            throw $exception;
        }

        return true;
    }

    public function vehicles(): array
    {
        $vehicles = [];
        $positions = collect($this->positions())->keyBy('device_ref');

        foreach ($this->devices() as $row) {
            $imei = static::text($row['imei'] ?? null);
            $position = $imei !== null ? $positions->get($imei) : null;

            $vehicles[] = [
                'device_ref'  => $imei,
                'agent_id'    => null,
                'plate'       => static::text($row['platenumber'] ?? null),
                'name'        => static::text($row['devicename'] ?? null),
                'latitude'    => $position['latitude'] ?? null,
                'longitude'   => $position['longitude'] ?? null,
                'located_at'  => $position['located_at'] ?? null,
                'odometer_km' => null,
            ];
        }

        return $vehicles;
    }

    public function positions(): array
    {
        $imeis = array_values(array_filter(array_map(fn (array $row): ?string => static::text($row['imei'] ?? null), $this->devices())));
        $positions = [];

        foreach (array_chunk($imeis, self::MAX_IMEIS) as $chunk) {
            foreach ($this->records($this->call('/api/track', ['imeis' => implode(',', $chunk)])) as $row) {
                $location = static::coordinates($row['latitude'] ?? null, $row['longitude'] ?? null);
                $at = static::timestamp($row['gpstime'] ?? null);

                if (! $location || ! $at) {
                    continue;
                }

                $positions[] = [
                    'device_ref' => static::text($row['imei'] ?? null),
                    'agent_id'   => null,
                    'latitude'   => $location[0],
                    'longitude'  => $location[1],
                    'located_at' => $at,
                    'speed_kmh'  => is_numeric($row['speed'] ?? null) ? (float) $row['speed'] : null,
                ];
            }
        }

        return $positions;
    }

    public function distance(Vehicle $vehicle, CarbonInterface $from, CarbonInterface $until): ?float
    {
        $imei = static::text($vehicle->telematics_device_ref);

        if ($imei === null || $until->lessThanOrEqualTo($from)) {
            return null;
        }

        // The platform answers only on :00 and :30, end exclusive: the start
        // is rounded down and the end up, to half an hour.
        $start = static::halfHour(CarbonImmutable::instance($from), up: false);
        $end = static::halfHour(CarbonImmutable::instance($until), up: true);
        $total = 0.0;

        while ($start->lessThan($end)) {
            $pieceEnd = $start->addDays(self::MAX_MILEAGE_DAYS)->min($end);

            $records = $this->records($this->call('/api/device/mileage', [
                'imeis'     => $imei,
                'begintime' => $start->getTimestamp(),
                'endtime'   => $pieceEnd->getTimestamp(),
            ]));

            $row = collect($records)->first(fn (array $row): bool => (string) ($row['imei'] ?? '') === $imei);

            if (! $row || ! is_numeric($row['mileage'] ?? null)) {
                return null;
            }

            $total += (float) $row['mileage'];
            $start = $pieceEnd;
        }

        return round($total, 1);
    }

    protected static function halfHour(CarbonImmutable $moment, bool $up): CarbonImmutable
    {
        $seconds = 1800;
        $timestamp = $moment->getTimestamp();
        $rounded = intdiv($timestamp, $seconds) * $seconds;

        if ($up && $rounded < $timestamp) {
            $rounded += $seconds;
        }

        return CarbonImmutable::createFromTimestamp($rounded);
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function devices(): array
    {
        return $this->records($this->call('/api/device/list', []));
    }

    protected function sharesTokenAcrossCompanies(): bool
    {
        return true;
    }

    /**
     * @return array{0: string, 1: int}
     */
    protected function signIn(): array
    {
        $time = time();

        $body = $this->get('/api/authorization', [
            'account'   => (string) $this->settings->telematics_username,
            'time'      => $time,
            'signature' => md5(md5((string) $this->settings->telematics_password).$time),
        ]);

        $code = (int) ($body['code'] ?? -1);

        if ($code === self::TOO_FREQUENT) {
            throw TelematicsException::because(TelematicsException::TOO_FREQUENT);
        }

        $token = $body['record']['access_token'] ?? null;

        if ($code !== 0 || ! is_string($token) || $token === '') {
            throw TelematicsException::because(TelematicsException::SIGN_IN_FAILED);
        }

        $lifetime = (int) ($body['record']['expires_in'] ?? self::TOKEN_SECONDS);

        return [$token, $lifetime > 0 ? min($lifetime, self::TOKEN_SECONDS) : self::TOKEN_SECONDS];
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    protected function call(string $path, array $query): array
    {
        $token = $this->token(fn (): array => $this->signIn());
        $body = $this->get($path, $query + ['access_token' => $token]);

        if (in_array((int) ($body['code'] ?? 0), self::TOKEN_ERRORS, true)) {
            $token = $this->renewToken($token, fn (): array => $this->signIn());
            $body = $this->get($path, $query + ['access_token' => $token]);
        }

        $code = (int) ($body['code'] ?? -1);

        if ($code === self::TOO_FREQUENT) {
            throw TelematicsException::because(TelematicsException::TOO_FREQUENT);
        }

        if (in_array($code, self::TOKEN_ERRORS, true)) {
            throw TelematicsException::because(TelematicsException::SIGN_IN_FAILED);
        }

        if ($code !== 0) {
            throw TelematicsException::because(TelematicsException::PLATFORM_ERROR, ['code' => $code]);
        }

        return $body;
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    protected function get(string $path, array $query): array
    {
        $response = $this->send(fn (): Response => $this->http()->get($this->baseUrl().$path, $query));

        if (! $response->successful()) {
            throw TelematicsException::because(TelematicsException::HTTP_ERROR, ['status' => $response->status()]);
        }

        $body = $response->json();

        if (! is_array($body)) {
            throw TelematicsException::because(TelematicsException::INVALID_RESPONSE);
        }

        return $body;
    }

    /**
     * @param  array<string, mixed>  $body
     * @return list<array<string, mixed>>
     */
    protected function records(array $body): array
    {
        $records = $body['record'] ?? [];

        return is_array($records) ? array_values(array_filter($records, 'is_array')) : [];
    }
}
