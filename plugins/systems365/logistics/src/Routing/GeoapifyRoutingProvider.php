<?php

namespace Systems365\Logistics\Routing;

use Closure;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Systems365\Logistics\Exceptions\RoutingRefused;
use Throwable;

/**
 * Road distance, travel time and a time matrix from Geoapify, a hosted
 * service on OpenStreetMap data (2026-12-16, Logistics plan "Geoapify routing
 * option").
 *
 * The host is fixed, so there is no address setting and no SSRF check to
 * repeat. The API key travels in the query string, so nothing from the
 * request or the response ever reaches a message, a log line or Sentry:
 * every failure becomes a translated RoutingRefused reason (the
 * TelematicsException rule).
 *
 * Stop order uses the Route Matrix and DEKA's own optimiser, never
 * Geoapify's optimize_stops: its credit cost was not stated when this was
 * built, and the matrix cost is known.
 */
class GeoapifyRoutingProvider implements RoutingProvider
{
    public const BASE_URL = 'https://api.geoapify.com/v1';

    /**
     * Geoapify answers at most 1,000 source x target pairs per matrix call;
     * DEKA asks every stop to every stop, so 31 stops (961 pairs).
     */
    public const MAX_MATRIX_POINTS = 31;

    /**
     * The same cap DEKA applies to OSRM for a plain route.
     */
    public const MAX_ROUTE_POINTS = 100;

    public const MODES = [
        'drive',
        'light_truck',
        'medium_truck',
        'truck',
        'heavy_truck',
        'long_truck',
        'truck_dangerous_goods',
    ];

    /**
     * Two points in Accra for the connection test on save: one Routing call,
     * one credit.
     */
    public const TEST_POINTS = [[5.6037, -0.1870], [5.5560, -0.1969]];

    public function __construct(protected string $apiKey, protected string $mode = 'drive')
    {
        if (! in_array($this->mode, self::MODES, true)) {
            $this->mode = 'drive';
        }
    }

    public function legs(array $points): ?array
    {
        if (count($points) < 2) {
            return [];
        }

        if (count($points) > self::MAX_ROUTE_POINTS) {
            throw RoutingRefused::because('too-many-stops', ['max' => self::MAX_ROUTE_POINTS]);
        }

        // Routing takes "lat,lon" pairs separated by pipes.
        $waypoints = implode('|', array_map(
            fn (array $point): string => sprintf('%.6F,%.6F', (float) $point[0], (float) $point[1]),
            $points,
        ));

        $body = $this->send(fn (PendingRequest $request): Response => $request->get(self::BASE_URL.'/routing', [
            'waypoints' => $waypoints,
            'mode'      => $this->mode,
            'format'    => 'json',
        ]));

        $legs = $body['results'][0]['legs'] ?? null;

        if (! is_array($legs) || count($legs) !== count($points) - 1) {
            throw RoutingRefused::because('provider-failed');
        }

        return array_map(fn ($leg): array => [
            'distance_km'      => round(((float) (is_array($leg) ? ($leg['distance'] ?? 0) : 0)) / 1000, 2),
            'duration_minutes' => round(((float) (is_array($leg) ? ($leg['time'] ?? 0) : 0)) / 60, 1),
        ], array_values($legs));
    }

    public function durations(array $points): ?array
    {
        $count = count($points);

        if ($count < 2) {
            return [[0.0]];
        }

        if ($count > self::MAX_MATRIX_POINTS) {
            throw RoutingRefused::because('too-many-stops', ['max' => self::MAX_MATRIX_POINTS]);
        }

        // The matrix takes [lon, lat], the reverse of Routing.
        $locations = array_map(
            fn (array $point): array => ['location' => [round((float) $point[1], 6), round((float) $point[0], 6)]],
            array_values($points),
        );

        $body = $this->send(fn (PendingRequest $request): Response => $request->post(self::BASE_URL.'/routematrix', [
            'mode'    => $this->mode,
            'sources' => $locations,
            'targets' => $locations,
        ]));

        $rows = $body['sources_to_targets'] ?? null;

        if (! is_array($rows) || count($rows) !== $count) {
            throw RoutingRefused::because('provider-failed');
        }

        $matrix = [];

        foreach (array_values($rows) as $row) {
            if (! is_array($row) || count($row) !== $count) {
                throw RoutingRefused::because('provider-failed');
            }

            // A pair with no road route comes back without a time; the
            // optimiser treats null as unknown.
            $matrix[] = array_map(
                fn ($cell): ?float => is_array($cell) && is_numeric($cell['time'] ?? null) ? (float) $cell['time'] : null,
                array_values($row),
            );
        }

        return $matrix;
    }

    /**
     * One Routing call between two fixed points. Refuses with the same
     * translated reasons as planning.
     */
    public function testConnection(): void
    {
        $this->legs(self::TEST_POINTS);
    }

    /**
     * @param  Closure(PendingRequest): Response  $call
     * @return array<string, mixed>
     */
    protected function send(Closure $call): array
    {
        try {
            $response = $call(
                Http::timeout(15)
                    ->connectTimeout(5)
                    ->withOptions(['allow_redirects' => false])
                    ->withQueryParameters(['apiKey' => $this->apiKey])
                    ->acceptJson()
            );
        } catch (Throwable) {
            // The exception text carries the full URL, key included.
            throw RoutingRefused::because('provider-unreachable');
        }

        if (in_array($response->status(), [401, 403], true)) {
            throw RoutingRefused::because('geoapify-key-refused');
        }

        if (! $response->successful() || ! is_array($response->json())) {
            throw RoutingRefused::because('provider-failed');
        }

        return (array) $response->json();
    }
}
