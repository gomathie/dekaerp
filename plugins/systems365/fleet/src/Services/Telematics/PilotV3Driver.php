<?php

namespace Systems365\Fleet\Services\Telematics;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\Response;
use Systems365\Fleet\Exceptions\TelematicsException;
use Systems365\Fleet\Models\Vehicle;

/**
 * PILOT User API v3 (Fleet plan T2; spec https://pilot-gps.com/doc/api/v3.en.yaml,
 * read 2026-12-14 and 2026-12-15).
 *
 * - Sign-in: POST /api/v3/auth/token {username, password, long_lived: true},
 *   answering token, expires_in and node_id. The long-lived token renews
 *   itself for 30 days after the last request (owner, 2026-12-14).
 * - Every call: Authorization: Bearer, and X-Node when node_id is not 0.
 *   On 401 the account signs in again once, under the lock, then fails.
 * - Vehicles GET /api/v3/vehicles (agentid, imei, vehiclenumber = plate,
 *   current_mileage, status), positions GET /api/v3/vehicles/status,
 *   distance GET /api/v3/vehicles/distance (agent_id, ts, te; at most 31
 *   days a call, so a longer range is asked in pieces).
 */
class PilotV3Driver extends HttpDriver
{
    public const MAX_DISTANCE_DAYS = 31;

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

        foreach ($this->data($this->get('/api/v3/vehicles')) as $row) {
            $status = is_array($row['status'] ?? null) ? $row['status'] : [];
            $location = static::coordinates($status['lat'] ?? null, $status['lon'] ?? null);

            $vehicles[] = [
                'device_ref'  => static::text($row['imei'] ?? null),
                'agent_id'    => static::text($row['agentid'] ?? null),
                'plate'       => static::text($row['vehiclenumber'] ?? null),
                'name'        => static::text($row['name'] ?? null) ?? static::text($row['vehiclenumber'] ?? null),
                'latitude'    => $location[0] ?? null,
                'longitude'   => $location[1] ?? null,
                'located_at'  => $location ? static::timestamp($status['unixtimestamp'] ?? null) : null,
                'odometer_km' => is_numeric($row['current_mileage'] ?? null) ? (float) $row['current_mileage'] : null,
            ];
        }

        return $vehicles;
    }

    public function positions(): array
    {
        $positions = [];

        foreach ($this->data($this->get('/api/v3/vehicles/status')) as $row) {
            $location = static::coordinates($row['lat'] ?? null, $row['lon'] ?? null);
            $at = static::timestamp($row['unixtimestamp'] ?? null);

            if (! $location || ! $at) {
                continue;
            }

            $positions[] = [
                'device_ref' => static::text($row['imei'] ?? null),
                'agent_id'   => static::text($row['agentid'] ?? null),
                'latitude'   => $location[0],
                'longitude'  => $location[1],
                'located_at' => $at,
                'speed_kmh'  => is_numeric($row['speed'] ?? null) ? (float) $row['speed'] : null,
            ];
        }

        return $positions;
    }

    public function distance(Vehicle $vehicle, CarbonInterface $from, CarbonInterface $until): ?float
    {
        $agentId = static::text($vehicle->telematics_agent_id);

        if ($agentId === null || $until->lessThanOrEqualTo($from)) {
            return null;
        }

        $total = 0.0;
        $start = CarbonImmutable::instance($from);
        $end = CarbonImmutable::instance($until);

        while ($start->lessThan($end)) {
            $pieceEnd = $start->addDays(self::MAX_DISTANCE_DAYS)->min($end);

            $body = $this->checked($this->get('/api/v3/vehicles/distance', [
                'agent_id' => $agentId,
                'ts'       => $start->getTimestamp(),
                'te'       => $pieceEnd->getTimestamp(),
            ]));

            $km = static::kilometres($body['distance'] ?? null);

            if ($km === null) {
                return null;
            }

            $total += $km;
            $start = $pieceEnd;
        }

        return round($total, 1);
    }

    /**
     * The spec gives `distance` as an object "from MileageCalculator" with no
     * fields named; a number, or the first of these keys, is read as km.
     */
    protected static function kilometres(mixed $distance): ?float
    {
        if (is_numeric($distance)) {
            return (float) $distance;
        }

        if (is_array($distance)) {
            foreach (['distance', 'total', 'km', 'mileage', 'value'] as $key) {
                if (is_numeric($distance[$key] ?? null)) {
                    return (float) $distance[$key];
                }
            }
        }

        return null;
    }

    /**
     * @return array{0: string, 1: int}
     */
    protected function signIn(): array
    {
        $response = $this->send(fn (): Response => $this->http()->post($this->baseUrl().'/api/v3/auth/token', [
            'username'   => (string) $this->settings->telematics_username,
            'password'   => (string) $this->settings->telematics_password,
            'long_lived' => true,
        ]));

        if (in_array($response->status(), [401, 403], true)) {
            throw TelematicsException::because(TelematicsException::SIGN_IN_FAILED);
        }

        if (! $response->successful()) {
            throw TelematicsException::because(TelematicsException::HTTP_ERROR, ['status' => $response->status()]);
        }

        $token = $response->json('token');

        if (! is_string($token) || $token === '') {
            throw TelematicsException::because(TelematicsException::INVALID_RESPONSE);
        }

        // The node travels with the token: it says which backend serves this
        // account, and is only known from the sign-in.
        $node = (int) ($response->json('node_id') ?? 0);
        $lifetime = (int) ($response->json('expires_in') ?? 0);

        return [$node.':'.$token, $lifetime > 0 ? min($lifetime, 30 * 86400) : 86400];
    }

    /**
     * @param  array<string, mixed>  $query
     */
    protected function get(string $path, array $query = []): Response
    {
        $session = $this->token(fn (): array => $this->signIn());
        $response = $this->call($session, $path, $query);

        if ($response->status() === 401) {
            $session = $this->renewToken($session, fn (): array => $this->signIn());
            $response = $this->call($session, $path, $query);

            if ($response->status() === 401) {
                throw TelematicsException::because(TelematicsException::SIGN_IN_FAILED);
            }
        }

        if (! $response->successful()) {
            throw TelematicsException::because(TelematicsException::HTTP_ERROR, ['status' => $response->status()]);
        }

        return $response;
    }

    /**
     * @param  array<string, mixed>  $query
     */
    protected function call(string $session, string $path, array $query): Response
    {
        [$node, $token] = array_pad(explode(':', $session, 2), 2, '');

        $request = $this->http()->withToken($token);

        if ((int) $node !== 0) {
            $request = $request->withHeaders(['X-Node' => (string) (int) $node]);
        }

        return $this->send(fn (): Response => $request->get($this->baseUrl().$path, $query));
    }

    /**
     * @return array<string, mixed>
     */
    protected function checked(Response $response): array
    {
        $body = $response->json();

        if (! is_array($body)) {
            throw TelematicsException::because(TelematicsException::INVALID_RESPONSE);
        }

        if ((int) ($body['code'] ?? 0) !== 0) {
            throw TelematicsException::because(TelematicsException::PLATFORM_ERROR, ['code' => (int) $body['code']]);
        }

        return $body;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function data(Response $response): array
    {
        $data = $this->checked($response)['data'] ?? null;

        if (! is_array($data)) {
            throw TelematicsException::because(TelematicsException::INVALID_RESPONSE);
        }

        return array_values(array_filter($data, 'is_array'));
    }
}
