<?php

namespace Systems365\Fleet\Services\Telematics;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\Response;
use Systems365\Fleet\Exceptions\TelematicsException;
use Systems365\Fleet\Models\Vehicle;

/**
 * PILOT User API v2: today's PilotClient behind the contract (Fleet plan T1),
 * with no change in what is sent.
 *
 * Credentials on every request, no session: username, password and
 * `functionName` as multipart fields to
 * POST https://{server}/api/CRIT/api.php?node={node}. `api_objectlist` lists
 * the vehicles with IMEI, PLATE, NAME, LATITUDE and LONGITUDE.
 */
class PilotV2Driver extends HttpDriver
{
    public function capabilities(): array
    {
        return [self::CAPABILITY_VEHICLES, self::CAPABILITY_POSITIONS];
    }

    public function testConnection(): bool
    {
        $response = $this->post('api_objectlist');

        return $response->successful() && is_array($response->json());
    }

    public function vehicles(): array
    {
        $vehicles = [];

        foreach ($this->objectList() as $row) {
            $location = static::coordinates($row['LATITUDE'] ?? null, $row['LONGITUDE'] ?? null);

            $vehicles[] = [
                'device_ref'  => static::text($row['IMEI'] ?? null),
                'agent_id'    => static::text($row['AGENTID'] ?? $row['AGENT_ID'] ?? null),
                'plate'       => static::text($row['PLATE'] ?? null),
                'name'        => static::text($row['NAME'] ?? null),
                'latitude'    => $location[0] ?? null,
                'longitude'   => $location[1] ?? null,
                // v2 sends no time with the position: it is the latest, read now.
                'located_at'  => $location ? CarbonImmutable::now() : null,
                'odometer_km' => null,
            ];
        }

        return $vehicles;
    }

    public function positions(): array
    {
        return array_values(array_map(fn (array $vehicle): array => [
            'device_ref' => $vehicle['device_ref'],
            'agent_id'   => $vehicle['agent_id'],
            'latitude'   => $vehicle['latitude'],
            'longitude'  => $vehicle['longitude'],
            'located_at' => $vehicle['located_at'],
            'speed_kmh'  => null,
        ], array_filter($this->vehicles(), fn (array $vehicle): bool => $vehicle['latitude'] !== null)));
    }

    /**
     * v2's mileage pages were never read (plan §5 research); v3 has it.
     */
    public function distance(Vehicle $vehicle, CarbonInterface $from, CarbonInterface $until): ?float
    {
        return null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function objectList(): array
    {
        $response = $this->post('api_objectlist');

        if (! $response->successful()) {
            throw TelematicsException::because(TelematicsException::HTTP_ERROR, ['status' => $response->status()]);
        }

        $rows = $response->json();

        if (! is_array($rows)) {
            throw TelematicsException::because(TelematicsException::INVALID_RESPONSE);
        }

        return array_values(array_filter($rows, 'is_array'));
    }

    /**
     * Credentials are sent as multipart form fields, as before T1; they must
     * not appear in any log.
     */
    protected function post(string $functionName): Response
    {
        $server = $this->baseUrl();
        $node = (int) (($this->settings->telematics_options['node'] ?? 1) ?: 1);

        return $this->send(fn (): Response => $this->http()
            ->asMultipart()
            ->post("{$server}/api/CRIT/api.php?node={$node}", [
                ['name' => 'username',     'contents' => (string) $this->settings->telematics_username],
                ['name' => 'password',     'contents' => (string) $this->settings->telematics_password],
                ['name' => 'functionName', 'contents' => $functionName],
            ]));
    }
}
