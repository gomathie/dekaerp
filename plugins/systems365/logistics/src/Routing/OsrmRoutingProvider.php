<?php

namespace Systems365\Logistics\Routing;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Systems365\Logistics\Exceptions\RoutingRefused;
use Throwable;

/**
 * Road distance, travel time and a time matrix from an OSRM server (D18
 * source 2). The server is the company's or the platform's; never the
 * public demo server in production (RoutingSettings::assertUsableUrl()).
 *
 * The response body is never logged or shown: it can echo coordinates.
 */
class OsrmRoutingProvider implements RoutingProvider
{
    /**
     * OSRM's default limit on coordinates per request.
     */
    public const MAX_POINTS = 100;

    public function __construct(protected string $baseUrl) {}

    public function legs(array $points): ?array
    {
        if (count($points) < 2) {
            return [];
        }

        $body = $this->get('route', $points, ['overview' => 'false', 'steps' => 'false']);

        $legs = $body['routes'][0]['legs'] ?? null;

        if (! is_array($legs) || count($legs) !== count($points) - 1) {
            throw RoutingRefused::because('provider-failed');
        }

        return array_map(fn (array $leg): array => [
            'distance_km'      => round(((float) ($leg['distance'] ?? 0)) / 1000, 2),
            'duration_minutes' => round(((float) ($leg['duration'] ?? 0)) / 60, 1),
        ], array_values($legs));
    }

    public function durations(array $points): ?array
    {
        if (count($points) < 2) {
            return [[0.0]];
        }

        $matrix = $this->get('table', $points, ['annotations' => 'duration'])['durations'] ?? null;

        if (! is_array($matrix) || count($matrix) !== count($points)) {
            throw RoutingRefused::because('provider-failed');
        }

        return $matrix;
    }

    /**
     * @param  list<array{0: float, 1: float}>  $points
     * @param  array<string, string>  $query
     * @return array<string, mixed>
     */
    protected function get(string $service, array $points, array $query): array
    {
        if (count($points) > self::MAX_POINTS) {
            throw RoutingRefused::because('too-many-stops', ['max' => self::MAX_POINTS]);
        }

        // Asked again at call time: the name may resolve elsewhere now.
        RoutingSettings::assertUsableUrl($this->baseUrl);

        // OSRM takes longitude first.
        $coordinates = implode(';', array_map(
            fn (array $point): string => sprintf('%.6F,%.6F', (float) $point[1], (float) $point[0]),
            $points,
        ));

        try {
            /** @var Response $response */
            $response = Http::timeout(15)
                ->connectTimeout(5)
                ->withOptions(['allow_redirects' => false])
                ->acceptJson()
                ->get($this->baseUrl.'/'.$service.'/v1/driving/'.$coordinates, $query);
        } catch (Throwable) {
            throw RoutingRefused::because('provider-unreachable');
        }

        if (! $response->successful() || $response->json('code') !== 'Ok') {
            throw RoutingRefused::because('provider-failed');
        }

        return (array) $response->json();
    }
}
