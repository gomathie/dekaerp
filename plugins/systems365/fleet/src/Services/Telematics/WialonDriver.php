<?php

namespace Systems365\Fleet\Services\Telematics;

use Carbon\CarbonInterface;
use Illuminate\Http\Client\Response;
use Systems365\Fleet\Exceptions\TelematicsException;
use Systems365\Fleet\Models\Vehicle;

/**
 * Wialon Hosting, Remote API (Fleet plan T3; facts in the plan's 2026-12-15
 * block, from sdk.wialon.com and help.wialon.com/en/api).
 *
 * - The company's access token sits in the encrypted password field; ask
 *   for a read-only one (view and online tracking), never the unlimited -1.
 * - token/login gives a session id (eid) that dies after 5 minutes without a
 *   request, so it is kept 4. Errors 1 and 1011 mean "session gone": sign in
 *   again once. Errors 1003 and 10 mean "too many": back off.
 * - Units come from core/search_items with flags for the base data (1), the
 *   IMEI (256), the last position (1024), counters (0x2000, odometer cnm)
 *   and profile fields (0x800000). The plate is the profile field named
 *   `registration_plate`, or the name the company gave on the GPS form
 *   (`telematics_options.plate_field`): Wialon has no fixed plate field.
 * - Distance: the unit's messages over the period, summed along the track.
 */
class WialonDriver extends HttpDriver
{
    public const UNIT_FLAGS = 0x00000001 | 0x00000100 | 0x00000400 | 0x00002000 | 0x00800000;

    public const DEFAULT_PLATE_FIELD = 'registration_plate';

    protected const SESSION_SECONDS = 300;

    protected const SESSION_ERRORS = [1, 1011];

    protected const TOO_MANY_ERRORS = [1003, 10];

    protected const SIGN_IN_ERRORS = [4, 7, 8];

    /**
     * At most this many messages for one distance question.
     */
    protected const MAX_MESSAGES = 20000;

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
        $plateField = trim((string) ($this->settings->telematics_options['plate_field'] ?? '')) ?: self::DEFAULT_PLATE_FIELD;
        $vehicles = [];

        foreach ($this->units() as $unit) {
            $position = is_array($unit['pos'] ?? null) ? $unit['pos'] : [];
            $location = static::coordinates($position['y'] ?? null, $position['x'] ?? null);

            $vehicles[] = [
                'device_ref'  => static::text($unit['uid'] ?? null),
                'agent_id'    => static::text($unit['id'] ?? null),
                'plate'       => $this->profileField($unit, $plateField),
                'name'        => static::text($unit['nm'] ?? null),
                'latitude'    => $location[0] ?? null,
                'longitude'   => $location[1] ?? null,
                'located_at'  => $location ? static::timestamp($position['t'] ?? null) : null,
                'odometer_km' => is_numeric($unit['cnm'] ?? null) ? (float) $unit['cnm'] : null,
            ];
        }

        return $vehicles;
    }

    public function positions(): array
    {
        $positions = [];

        foreach ($this->units() as $unit) {
            $position = is_array($unit['pos'] ?? null) ? $unit['pos'] : [];
            $location = static::coordinates($position['y'] ?? null, $position['x'] ?? null);
            $at = static::timestamp($position['t'] ?? null);

            if (! $location || ! $at) {
                continue;
            }

            $positions[] = [
                'device_ref' => static::text($unit['uid'] ?? null),
                'agent_id'   => static::text($unit['id'] ?? null),
                'latitude'   => $location[0],
                'longitude'  => $location[1],
                'located_at' => $at,
                'speed_kmh'  => is_numeric($position['s'] ?? null) ? (float) $position['s'] : null,
            ];
        }

        return $positions;
    }

    public function distance(Vehicle $vehicle, CarbonInterface $from, CarbonInterface $until): ?float
    {
        $unitId = static::text($vehicle->telematics_agent_id);

        if ($unitId === null || ! ctype_digit($unitId) || $until->lessThanOrEqualTo($from)) {
            return null;
        }

        $body = $this->call('messages/load_interval', [
            'itemId'     => (int) $unitId,
            'timeFrom'   => $from->getTimestamp(),
            'timeTo'     => $until->getTimestamp() - 1,
            'flags'      => 0x0001,
            'flagsMask'  => 0xFF01,
            'loadCount'  => self::MAX_MESSAGES,
        ]);

        $points = [];

        foreach ((array) ($body['messages'] ?? []) as $message) {
            $position = is_array($message['pos'] ?? null) ? $message['pos'] : null;
            $location = $position ? static::coordinates($position['y'] ?? null, $position['x'] ?? null) : null;

            if ($location && is_numeric($message['t'] ?? $position['t'] ?? null)) {
                $points[] = [$location[0], $location[1], (int) ($message['t'] ?? $position['t'])];
            }
        }

        // Frees the messages layer on Wialon's side; its answer does not matter.
        $this->call('messages/unload', []);

        return $points === [] ? null : TrackDistance::along($points);
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function units(): array
    {
        $body = $this->call('core/search_items', [
            'spec' => [
                'itemsType'     => 'avl_unit',
                'propName'      => 'sys_name',
                'propValueMask' => '*',
                'sortType'      => 'sys_name',
            ],
            'force' => 1,
            'flags' => self::UNIT_FLAGS,
            'from'  => 0,
            'to'    => 0,
        ]);

        if (! is_array($body['items'] ?? null)) {
            throw TelematicsException::because(TelematicsException::INVALID_RESPONSE);
        }

        return array_values(array_filter($body['items'], 'is_array'));
    }

    /**
     * @param  array<string, mixed>  $unit
     */
    protected function profileField(array $unit, string $name): ?string
    {
        foreach ((array) ($unit['pflds'] ?? []) as $field) {
            if (is_array($field) && strcasecmp((string) ($field['n'] ?? ''), $name) === 0) {
                return static::text($field['v'] ?? null);
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function call(string $service, array $params): array
    {
        $session = $this->token(fn (): array => $this->signIn());
        $body = $this->request($service, $params, $session);

        if (in_array($this->error($body), self::SESSION_ERRORS, true)) {
            $session = $this->renewToken($session, fn (): array => $this->signIn());
            $body = $this->request($service, $params, $session);
        }

        $this->assertNoError($body);

        return $body;
    }

    /**
     * @return array{0: string, 1: int}
     */
    protected function signIn(): array
    {
        $body = $this->request('token/login', ['token' => (string) $this->settings->telematics_password]);

        $error = $this->error($body);

        if ($error !== null && in_array($error, [...self::SIGN_IN_ERRORS, ...self::SESSION_ERRORS], true)) {
            throw TelematicsException::because(TelematicsException::SIGN_IN_FAILED);
        }

        $this->assertNoError($body);

        $eid = $body['eid'] ?? null;

        if (! is_string($eid) || $eid === '') {
            throw TelematicsException::because(TelematicsException::INVALID_RESPONSE);
        }

        return [$eid, self::SESSION_SECONDS];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function request(string $service, array $params, ?string $session = null): array
    {
        $query = ['svc' => $service] + ($session !== null ? ['sid' => $session] : []);

        $response = $this->send(fn (): Response => $this->http()->asForm()->post(
            $this->baseUrl().'/wialon/ajax.html?'.http_build_query($query),
            ['params' => json_encode((object) $params)],
        ));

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
     */
    protected function error(array $body): ?int
    {
        return isset($body['error']) && is_numeric($body['error']) && (int) $body['error'] !== 0 ? (int) $body['error'] : null;
    }

    /**
     * @param  array<string, mixed>  $body
     */
    protected function assertNoError(array $body): void
    {
        $error = $this->error($body);

        if ($error === null) {
            return;
        }

        if (in_array($error, self::TOO_MANY_ERRORS, true)) {
            throw TelematicsException::because(TelematicsException::TOO_FREQUENT);
        }

        if (in_array($error, self::SESSION_ERRORS, true)) {
            throw TelematicsException::because(TelematicsException::SIGN_IN_FAILED);
        }

        throw TelematicsException::because(TelematicsException::PLATFORM_ERROR, ['code' => $error]);
    }
}
