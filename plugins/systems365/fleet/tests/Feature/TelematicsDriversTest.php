<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Systems365\Fleet\Enums\TelematicsProvider;
use Systems365\Fleet\Exceptions\TelematicsException;
use Systems365\Fleet\Models\CompanySetting;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Services\Telematics\PilotV2Driver;
use Systems365\Fleet\Services\Telematics\PilotV3Driver;
use Systems365\Fleet\Services\Telematics\ProTrackDriver;
use Systems365\Fleet\Services\Telematics\TelematicsAddress;
use Systems365\Fleet\Services\Telematics\TelematicsDrivers;
use Systems365\Fleet\Services\Telematics\WialonDriver;

require_once __DIR__.'/../Helpers/FleetHelper.php';

/**
 * Fleet plan §5 T1-T4: one contract, one driver per platform and version, each
 * pinned against Http::fake() answers copied from the documented shapes.
 */
beforeEach(function () {
    FleetHelper::install();
    Cache::flush();
});

function gpsSettings(int $companyId, TelematicsProvider $provider, array $values = []): CompanySetting
{
    $settings = new CompanySetting(['company_id' => $companyId]);
    $settings->fill(array_merge([
        'telematics_provider' => $provider,
        'telematics_username' => 'fleet-user',
        'telematics_password' => 'fleet-secret',
    ], $values));

    return $settings;
}

it('picks the driver from the provider and the PILOT version, v2 when none is stored', function () {
    $company = FleetHelper::company();

    expect(TelematicsDrivers::for(gpsSettings($company->id, TelematicsProvider::PILOT, ['telematics_server' => 'https://africa.pilot-gps.com'])))->toBeInstanceOf(PilotV2Driver::class)
        ->and(TelematicsDrivers::for(gpsSettings($company->id, TelematicsProvider::PILOT, ['telematics_server' => 'https://pilot-gps.africa', 'telematics_options' => ['api_version' => 'v3']])))->toBeInstanceOf(PilotV3Driver::class)
        ->and(TelematicsDrivers::for(gpsSettings($company->id, TelematicsProvider::WIALON, ['telematics_username' => null])))->toBeInstanceOf(WialonDriver::class)
        ->and(TelematicsDrivers::for(gpsSettings($company->id, TelematicsProvider::PROTRACK365)))->toBeInstanceOf(ProTrackDriver::class)
        // iTrackCare is not offered until its HTTPS certificate is fixed (TQ3).
        ->and(fn () => TelematicsDrivers::for(gpsSettings($company->id, TelematicsProvider::ITRACKCARE)))->toThrow(TelematicsException::class)
        ->and(TelematicsProvider::options())->not->toHaveKey('itrackcare')->toHaveKey('protrack365');
});

it('sends PILOT v2 exactly what it sent before T1', function () {
    $company = FleetHelper::company();

    Http::fake(['pilot.example.test/*' => Http::response([
        ['PLATE' => 'GR-1-26', 'NAME' => 'Pool car', 'IMEI' => '350000000000001', 'LATITUDE' => '5.6037', 'LONGITUDE' => '-0.1870'],
        ['PLATE' => 'GR-2-26', 'NAME' => 'Parked', 'IMEI' => '350000000000002', 'LATITUDE' => '0', 'LONGITUDE' => '0'],
    ])]);

    $vehicles = (new PilotV2Driver(gpsSettings($company->id, TelematicsProvider::PILOT, ['telematics_server' => 'https://pilot.example.test/'])))->vehicles();

    Http::assertSent(function (Request $request): bool {
        $fields = collect($request->data())->pluck('contents', 'name');

        return $request->method() === 'POST'
            && $request->url() === 'https://pilot.example.test/api/CRIT/api.php?node=1'
            && $fields->get('username') === 'fleet-user'
            && $fields->get('password') === 'fleet-secret'
            && $fields->get('functionName') === 'api_objectlist';
    });

    expect($vehicles)->toHaveCount(2)
        ->and($vehicles[0]['plate'])->toBe('GR-1-26')
        ->and($vehicles[0]['device_ref'])->toBe('350000000000001')
        ->and($vehicles[0]['latitude'])->toBe(5.6037)
        // (0, 0) is "no position yet", not the Gulf of Guinea.
        ->and($vehicles[1]['latitude'])->toBeNull();
});

it('refuses a GPS address that is local, private or not HTTPS before any request', function (string $server) {
    $company = FleetHelper::company();
    Http::fake();

    expect(fn () => (new PilotV2Driver(gpsSettings($company->id, TelematicsProvider::PILOT, ['telematics_server' => $server])))->vehicles())
        ->toThrow(TelematicsException::class, __('fleet::services/telematics.errors.address-refused'));

    Http::assertNothingSent();
})->with([
    'plain http'   => 'http://africa.pilot-gps.com',
    'localhost'    => 'https://localhost',
    'private ip'   => 'https://10.0.0.5',
    'loopback'     => 'https://127.0.0.1',
    'metadata'     => 'https://169.254.169.254',
    'credentials'  => 'https://user:pass@africa.pilot-gps.com',
    'decimal ip'   => 'https://2130706433',
]);

it('accepts only PILOT\'s own servers for v3', function () {
    $company = FleetHelper::company();
    $v3 = fn (string $link) => gpsSettings($company->id, TelematicsProvider::PILOT, ['telematics_server' => $link, 'telematics_options' => ['api_version' => 'v3']]);

    expect(TelematicsAddress::baseUrl($v3('https://pilot-gps.africa/pilot/login')))->toBe('https://pilot-gps.africa')
        ->and(TelematicsAddress::baseUrl($v3('https://blade.pilot-gps.com')))->toBe('https://blade.pilot-gps.com')
        ->and(fn () => TelematicsAddress::baseUrl($v3('https://pilot-gps.africa.attacker.test')))->toThrow(TelematicsException::class)
        ->and(fn () => TelematicsAddress::baseUrl($v3('https://evil.test')))->toThrow(TelematicsException::class);
});

it('signs in to PILOT v3 with a long-lived token, sends it with the node, and keeps it encrypted', function () {
    $company = FleetHelper::company();

    Http::fake([
        'pilot-gps.africa/api/v3/auth/token' => Http::response(['token' => 'tok-1', 'expires_in' => 2592000, 'node_id' => 2]),
        'pilot-gps.africa/api/v3/vehicles'   => Http::response(['code' => 0, 'msg' => 'OK', 'data' => [
            ['agentid'   => 9003, 'imei' => '356307046873054', 'vehiclenumber' => 'GT-9003-26', 'current_mileage' => 1200.5,
                'status' => ['unixtimestamp' => 1765800000, 'lat' => 5.6, 'lon' => -0.18]],
        ]]),
    ]);

    $driver = new PilotV3Driver(gpsSettings($company->id, TelematicsProvider::PILOT, [
        'telematics_server' => 'https://pilot-gps.africa', 'telematics_options' => ['api_version' => 'v3'],
    ]));

    $vehicles = $driver->vehicles();
    $driver->vehicles();

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/api/v3/auth/token')
        && $request['long_lived'] === true && $request['username'] === 'fleet-user');
    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/api/v3/vehicles')
        && $request->hasHeader('Authorization', 'Bearer tok-1') && $request->hasHeader('X-Node', '2'));
    // One sign-in for two calls: the token is reused from the cache.
    expect(Http::recorded(fn (Request $request): bool => str_ends_with($request->url(), '/auth/token')))->toHaveCount(1)
        ->and($vehicles[0])->toMatchArray(['agent_id' => '9003', 'device_ref' => '356307046873054', 'plate' => 'GT-9003-26', 'odometer_km' => 1200.5]);

    // Kept in the cache, never in clear (the test cache is the array store).
    $stored = (fn (): array => $this->storage)->call(Cache::getStore());

    expect($stored)->not->toBeEmpty()
        ->and(json_encode($stored))->not->toContain('tok-1');
});

it('signs in to PILOT v3 again once when the token is refused, then fails', function () {
    $company = FleetHelper::company();

    Http::fake([
        'pilot-gps.africa/api/v3/auth/token' => Http::sequence()
            ->push(['token' => 'old', 'expires_in' => 3600, 'node_id' => 0])
            ->push(['token' => 'new', 'expires_in' => 3600, 'node_id' => 0]),
        'pilot-gps.africa/api/v3/vehicles/status' => function (Request $request) {
            return $request->hasHeader('Authorization', 'Bearer new')
                ? Http::response(['code' => 0, 'data' => [['agentid' => 7, 'imei' => '1', 'lat' => 5.1, 'lon' => -0.1, 'unixtimestamp' => '1765800000']]])
                : Http::response(['code' => 1, 'msg' => 'Unauthorized'], 401);
        },
    ]);

    $positions = (new PilotV3Driver(gpsSettings($company->id, TelematicsProvider::PILOT, [
        'telematics_server' => 'https://pilot-gps.africa', 'telematics_options' => ['api_version' => 'v3'],
    ])))->positions();

    expect($positions)->toHaveCount(1)
        ->and($positions[0]['agent_id'])->toBe('7');
    // node_id 0: no X-Node header.
    Http::assertNotSent(fn (Request $request): bool => $request->hasHeader('X-Node'));
});

it('asks PILOT v3 for distance in pieces of at most 31 days', function () {
    $company = FleetHelper::company();
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'telematics_agent_id' => '9003']);

    Http::fake([
        'pilot-gps.africa/api/v3/auth/token'         => Http::response(['token' => 't', 'expires_in' => 3600, 'node_id' => 0]),
        'pilot-gps.africa/api/v3/vehicles/distance*' => Http::response(['code' => 0, 'msg' => 'OK', 'distance' => ['distance' => 100.25]]),
    ]);

    $km = (new PilotV3Driver(gpsSettings($company->id, TelematicsProvider::PILOT, [
        'telematics_server' => 'https://pilot-gps.africa', 'telematics_options' => ['api_version' => 'v3'],
    ])))->distance($vehicle, Carbon::parse('2026-10-01'), Carbon::parse('2026-12-01'));

    $calls = Http::recorded(fn (Request $request): bool => str_contains($request->url(), '/vehicles/distance'));

    expect($calls)->toHaveCount(2)
        ->and($km)->toBe(200.5);

    foreach ($calls as [$request]) {
        expect((int) $request['te'] - (int) $request['ts'])->toBeLessThanOrEqual(31 * 86400)
            ->and($request['agent_id'])->toBe('9003');
    }
});

it('reads Wialon units with the plate from the named profile field and signs in again on a lost session', function () {
    $company = FleetHelper::company();
    $logins = 0;

    Http::fake(['hst-api.wialon.com/*' => function (Request $request) use (&$logins) {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        if ($query['svc'] === 'token/login') {
            $logins++;

            return Http::response(['eid' => 'eid-'.$logins]);
        }

        if (($query['sid'] ?? null) === 'eid-1') {
            return Http::response(['error' => 1]);
        }

        return Http::response(['items' => [[
            'id'    => 734455,
            'nm'    => 'Truck 12',
            'uid'   => '863071010000001',
            'pos'   => ['x' => -0.19, 'y' => 5.61, 't' => 1765800000, 's' => 42],
            'cnm'   => 15230,
            'pflds' => ['1' => ['id' => 1, 'n' => 'plate_no', 'v' => 'GW-12-26']],
        ]]]);
    }]);

    $vehicles = (new WialonDriver(gpsSettings($company->id, TelematicsProvider::WIALON, [
        'telematics_username' => null, 'telematics_password' => str_repeat('a', 72), 'telematics_options' => ['plate_field' => 'plate_no'],
    ])))->vehicles();

    expect($logins)->toBe(2)
        ->and($vehicles[0])->toMatchArray(['agent_id' => '734455', 'device_ref' => '863071010000001', 'plate' => 'GW-12-26', 'name' => 'Truck 12', 'odometer_km' => 15230.0]);

    Http::assertSent(function (Request $request): bool {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return $query['svc'] === 'core/search_items'
            && json_decode($request['params'], true)['flags'] === WialonDriver::UNIT_FLAGS;
    });
});

it('backs off when Wialon says too many requests', function () {
    $company = FleetHelper::company();

    Http::fake(['hst-api.wialon.com/*' => Http::sequence()
        ->push(['eid' => 'e1'])
        ->push(['error' => 1003])]);

    expect(fn () => (new WialonDriver(gpsSettings($company->id, TelematicsProvider::WIALON, ['telematics_password' => 'token'])))->positions())
        ->toThrow(TelematicsException::class, __('fleet::services/telematics.errors.too-frequent'));
});

it('signs ProTrack365 in with md5(md5(password) + time) over HTTPS and shares one token per account', function () {
    $first = FleetHelper::company();
    $second = FleetHelper::company();

    Http::fake([
        'api.protrack365.com/api/authorization*' => Http::response(['code' => 0, 'record' => ['access_token' => 'pt-token', 'expires_in' => 7200]]),
        'api.protrack365.com/api/device/list*'   => Http::response(['code' => 0, 'record' => [['imei' => '868120000000001', 'devicename' => 'Van', 'platenumber' => 'GE-5-26']]]),
        'api.protrack365.com/api/track*'         => Http::response(['code' => 0, 'record' => [['imei' => '868120000000001', 'latitude' => 5.55, 'longitude' => -0.2, 'gpstime' => 1765800000, 'speed' => 30]]]),
    ]);

    $vehicles = (new ProTrackDriver(gpsSettings($first->id, TelematicsProvider::PROTRACK365)))->vehicles();
    (new ProTrackDriver(gpsSettings($second->id, TelematicsProvider::PROTRACK365)))->positions();

    $signIns = Http::recorded(fn (Request $request): bool => str_contains($request->url(), '/api/authorization'));

    // A new token voids the old one: two companies on one account share it.
    expect($signIns)->toHaveCount(1)
        ->and($vehicles[0])->toMatchArray(['device_ref' => '868120000000001', 'plate' => 'GE-5-26', 'name' => 'Van', 'latitude' => 5.55]);

    [$request] = $signIns[0];

    expect($request->url())->toStartWith('https://api.protrack365.com/')
        ->and($request['signature'])->toBe(md5(md5('fleet-secret').$request['time']))
        ->and($request['account'])->toBe('fleet-user');
});

it('uses plain HTTP for the ProTrack family only when the company switched it on', function () {
    $company = FleetHelper::company();

    expect(TelematicsAddress::baseUrl(gpsSettings($company->id, TelematicsProvider::ITRACKCARE)))->toBe('https://api.itrackcare.com')
        ->and(TelematicsAddress::baseUrl(gpsSettings($company->id, TelematicsProvider::ITRACKCARE, ['telematics_options' => ['allow_http' => true]])))->toBe('http://api.itrackcare.com')
        // Every other platform stays HTTPS only, whatever is stored.
        ->and(TelematicsAddress::baseUrl(gpsSettings($company->id, TelematicsProvider::WIALON, ['telematics_options' => ['allow_http' => true]])))->toBe('https://hst-api.wialon.com');
});

it('backs off on ProTrack "too frequent" (10009) instead of retrying', function () {
    $company = FleetHelper::company();

    Http::fake([
        'api.protrack365.com/api/authorization*' => Http::response(['code' => 0, 'record' => ['access_token' => 't', 'expires_in' => 7200]]),
        'api.protrack365.com/api/device/list*'   => Http::response(['code' => 10009, 'message' => 'too frequent']),
    ]);

    expect(fn () => (new ProTrackDriver(gpsSettings($company->id, TelematicsProvider::PROTRACK365)))->vehicles())
        ->toThrow(TelematicsException::class, __('fleet::services/telematics.errors.too-frequent'));

    expect(Http::recorded(fn (Request $request): bool => str_contains($request->url(), '/device/list')))->toHaveCount(1);
});

it('does not sign a second worker in when another already renewed the ProTrack token', function () {
    $company = FleetHelper::company();
    Http::fake();

    $driver = new class(gpsSettings($company->id, TelematicsProvider::PROTRACK365)) extends ProTrackDriver
    {
        public function renewAfter(string $stale): string
        {
            return $this->renewToken($stale, fn (): array => throw new RuntimeException('signed in twice'));
        }

        public function store(string $token): void
        {
            Cache::put($this->tokenKey(), Crypt::encryptString($token), 600);
        }
    };

    // Worker A saw "old" fail; worker B renewed to "fresh" meanwhile.
    $driver->store('fresh');

    expect($driver->renewAfter('old'))->toBe('fresh');
    Http::assertNothingSent();
});

it('asks ProTrack mileage in pieces of at most 7 days on half hours, end exclusive', function () {
    $company = FleetHelper::company();
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'telematics_device_ref' => '868120000000001']);

    Http::fake([
        'api.protrack365.com/api/authorization*'  => Http::response(['code' => 0, 'record' => ['access_token' => 't', 'expires_in' => 7200]]),
        'api.protrack365.com/api/device/mileage*' => Http::response(['code' => 0, 'record' => [['imei' => '868120000000001', 'mileage' => 12.5]]]),
    ]);

    $km = (new ProTrackDriver(gpsSettings($company->id, TelematicsProvider::PROTRACK365)))
        ->distance($vehicle, Carbon::parse('2026-12-01 08:10'), Carbon::parse('2026-12-10 17:40'));

    $calls = Http::recorded(fn (Request $request): bool => str_contains($request->url(), '/device/mileage'));

    expect($calls)->toHaveCount(2)
        ->and($km)->toBe(25.0);

    foreach ($calls as [$request]) {
        expect((int) $request['begintime'] % 1800)->toBe(0)
            ->and((int) $request['endtime'] % 1800)->toBe(0)
            ->and((int) $request['endtime'] - (int) $request['begintime'])->toBeLessThanOrEqual(7 * 86400);
    }
});

it('never puts a password, token or signature in an error message', function () {
    $company = FleetHelper::company();

    Http::fake(['api.protrack365.com/*' => Http::response('{"code":10001,"message":"bad password fleet-secret"}', 200)]);

    try {
        (new ProTrackDriver(gpsSettings($company->id, TelematicsProvider::PROTRACK365)))->vehicles();
        $this->fail('expected a refusal');
    } catch (TelematicsException $exception) {
        expect($exception->getMessage())->not->toContain('fleet-secret')
            ->not->toContain('fleet-user')
            ->toBe(__('fleet::services/telematics.errors.sign-in-failed'));
    }
});
