<?php

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Logistics\Enums\RoutingSource;
use Systems365\Logistics\Enums\ShipmentEventSource;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Exceptions\RoutingRefused;
use Systems365\Logistics\Filament\Clusters\Configurations\Pages\ManageCompanySettings;
use Systems365\Logistics\Filament\Clusters\Operations\Resources\TripResource\Pages\ViewTrip;
use Systems365\Logistics\Filament\Clusters\Operations\Resources\TripResource\RelationManagers\StopsRelationManager;
use Systems365\Logistics\Filament\IntegrationContributions;
use Systems365\Logistics\Models\CompanySetting;
use Systems365\Logistics\Models\Stop;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Routing\GeoapifyRoutingProvider;
use Systems365\Logistics\Routing\RoutingSettings;
use Systems365\Logistics\Services\DispatchService;
use Systems365\Logistics\Services\RoutePlanner;
use Systems365\Logistics\Services\ShipmentWorkflow;
use Systems365\Security\Models\User;
use Systems365\Support\Filament\Clusters\Settings\Pages\Integrations;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

/**
 * Geoapify as a routing provider (2026-12-16, Logistics plan "Geoapify routing
 * option"): Routing for distances, the Route Matrix for stop order, the key
 * encrypted and never in a message, a connection test before saving, and
 * the OpenStreetMap and Geoapify credits on the Stops tab.
 */
const GEOAPIFY_TEST_KEY = 'testkey0123456789abcdef0123456789';

beforeEach(function () {
    LogisticsHelper::install();

    URL::resolveMissingNamedRoutesUsing(fn (): string => '#');

    $this->company = LogisticsHelper::enable(LogisticsHelper::company());

    config(['logistics.routing.geoapify_key' => '']);
});

function geoapifyTrip($company, int $shipments = 1): Trip
{
    $trip = Trip::create([
        'company_id'       => $company->id,
        'state'            => TripState::PLANNED,
        'vehicle_id'       => Vehicle::factory()->create(['company_id' => $company->id])->id,
        'driver_id'        => Driver::factory()->create(['company_id' => $company->id, 'license_expires_at' => now()->addYear()])->id,
        'planned_start_at' => now()->setTime(8, 0)->addDay(),
    ]);

    $loaded = collect(range(1, $shipments))->map(function () use ($company) {
        $shipment = LogisticsHelper::shipment($company);

        app(ShipmentWorkflow::class)->transition($shipment, ShipmentState::CONFIRMED, ['source' => ShipmentEventSource::SYSTEM]);

        return $shipment->refresh();
    });

    app(DispatchService::class)->assign($trip, $loaded);

    foreach (app(RoutePlanner::class)->stops($trip->refresh())->values() as $index => $stop) {
        $stop->forceFill(['latitude' => 5.6 + $index / 100, 'longitude' => -0.2 + $index / 100])->save();
    }

    return $trip->refresh();
}

function useGeoapify($company, string $mode = 'truck'): void
{
    CompanySetting::forCompany($company->id)->forceFill([
        'routing_provider' => RoutingSource::GEOAPIFY,
        'routing_options'  => ['api_key' => Crypt::encryptString(GEOAPIFY_TEST_KEY), 'mode' => $mode],
    ])->save();
}

function geoapifyLegs(int $count): array
{
    return ['results' => [['legs' => array_fill(0, $count, ['distance' => 1000, 'time' => 60])]]];
}

it('plans distances and arrival times with Geoapify', function () {
    CompanyHelper::actingAsCompanyUser($this->company, ['update_logistics_trip', 'assign_logistics_shipment']);

    Http::preventStrayRequests();
    Http::fake([
        'api.geoapify.com/v1/routing*' => Http::response(['results' => [['legs' => [['distance' => 12500, 'time' => 1800]]]]]),
    ]);

    useGeoapify($this->company);
    $trip = geoapifyTrip($this->company);

    app(RoutePlanner::class)->plan($trip);

    $trip->refresh();

    expect((float) $trip->planned_distance_km)->toBe(12.5)
        ->and($trip->planned_duration_minutes)->toBe(30)
        ->and($trip->routing_source)->toBe(RoutingSource::GEOAPIFY);

    // Read the query from the URL actually sent: $request['apiKey'] only sees
    // the per-call query, not withQueryParameters(), where the key is set.
    Http::assertSent(function (Request $request): bool {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return str_starts_with($request->url(), 'https://api.geoapify.com/v1/routing?')
            && ($query['apiKey'] ?? null) === GEOAPIFY_TEST_KEY
            && ($query['mode'] ?? null) === 'truck'
            && ($query['waypoints'] ?? null) === '5.600000,-0.200000|5.610000,-0.190000';
    });
});

it('orders stops from the Geoapify route matrix and treats a missing route as unknown', function () {
    CompanyHelper::actingAsCompanyUser($this->company, ['update_logistics_trip', 'assign_logistics_shipment']);

    $cell = fn (?int $seconds): array => $seconds === null ? ['distance' => null, 'time' => null] : ['distance' => $seconds * 10, 'time' => $seconds];

    Http::preventStrayRequests();
    Http::fake([
        'api.geoapify.com/v1/routematrix*' => Http::response(['sources_to_targets' => [
            [$cell(0), $cell(100), $cell(10), $cell(null)],
            [$cell(100), $cell(0), $cell(50), $cell(60)],
            [$cell(10), $cell(50), $cell(0), $cell(5)],
            [$cell(50), $cell(60), $cell(5), $cell(0)],
        ]]),
        'api.geoapify.com/v1/routing*' => Http::response(geoapifyLegs(3)),
    ]);

    useGeoapify($this->company);
    $trip = geoapifyTrip($this->company, 2);
    $original = app(RoutePlanner::class)->stops($trip)->values()->pluck('id')->all();

    app(RoutePlanner::class)->plan($trip, optimise: true);

    $order = app(RoutePlanner::class)->stops($trip)->values()
        ->map(fn (Stop $stop) => array_search($stop->id, $original, true))
        ->all();

    expect($order)->toBe([0, 2, 3, 1])
        ->and((float) $trip->refresh()->planned_distance_km)->toBe(3.0);

    // The matrix takes [lon, lat], the reverse of Routing.
    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/routematrix')
        && $request->method() === 'POST'
        && $request['sources'][0]['location'] === [-0.2, 5.6]
        && $request['mode'] === 'truck');
});

it('refuses a matrix of more than 31 stops without calling Geoapify', function () {
    Http::preventStrayRequests();
    Http::fake();

    $points = array_map(fn (int $i): array => [5.0 + $i / 100, -0.2], range(1, 32));

    expect(fn () => (new GeoapifyRoutingProvider(GEOAPIFY_TEST_KEY))->durations($points))
        ->toThrow(RoutingRefused::class, __('logistics::routing.refusals.too-many-stops', ['max' => 31]));

    Http::assertNothingSent();
});

it('never puts the key or the address in a refusal', function (Closure $fake, string $reason) {
    Http::preventStrayRequests();
    Http::fake(['api.geoapify.com/*' => $fake]);

    try {
        (new GeoapifyRoutingProvider(GEOAPIFY_TEST_KEY))->testConnection();
        $this->fail('The call should have been refused.');
    } catch (RoutingRefused $e) {
        expect($e->getMessage())->toBe(__('logistics::routing.refusals.'.$reason))
            ->not->toContain(GEOAPIFY_TEST_KEY)
            ->not->toContain('geoapify.com');
    }
})->with([
    'connection error' => [fn () => fn () => throw new ConnectionException('cURL error 28 for https://api.geoapify.com/v1/routing?apiKey='.GEOAPIFY_TEST_KEY), 'provider-unreachable'],
    'server error'     => [fn () => fn () => Http::response(['statusCode' => 500, 'message' => 'apiKey='.GEOAPIFY_TEST_KEY], 500), 'provider-failed'],
    'refused key'      => [fn () => fn () => Http::response(['statusCode' => 401, 'error' => 'Unauthorized'], 401), 'geoapify-key-refused'],
]);

it('saves a Geoapify key only after a test call passes, encrypted and never shown again', function () {
    FilamentHelper::actingAsCompanyUser($this->company, ['page_logistics_manage_company_settings']);

    Http::preventStrayRequests();
    Http::fake(['api.geoapify.com/v1/routing*' => Http::response(geoapifyLegs(1))]);

    Livewire::test(ManageCompanySettings::class)
        ->fillForm([
            'routing_provider'         => RoutingSource::GEOAPIFY->value,
            'routing_options.api_key'  => GEOAPIFY_TEST_KEY,
            'routing_options.mode'     => 'medium_truck',
        ])
        ->call('save')
        ->assertHasNoErrors();

    Http::assertSentCount(1);

    $raw = (string) DB::table('logistics_company_settings')->where('company_id', $this->company->id)->value('routing_options');

    expect($raw)->not->toContain(GEOAPIFY_TEST_KEY)
        ->and(RoutingSettings::sourceFor($this->company->id))->toBe(RoutingSource::GEOAPIFY)
        ->and(RoutingSettings::geoapifyKey($this->company->id))->toBe(GEOAPIFY_TEST_KEY)
        ->and(RoutingSettings::geoapifyMode($this->company->id))->toBe('medium_truck');

    // Reopened, the field is empty; saved again empty, the key stays and
    // Geoapify is not asked again.
    Livewire::test(ManageCompanySettings::class)
        ->assertFormSet(['routing_options.api_key' => null])
        ->assertDontSeeHtml(GEOAPIFY_TEST_KEY)
        ->call('save')
        ->assertHasNoErrors();

    Http::assertSentCount(1);

    expect(RoutingSettings::geoapifyKey($this->company->id))->toBe(GEOAPIFY_TEST_KEY);
});

it('saves nothing when the Geoapify test call fails', function () {
    FilamentHelper::actingAsCompanyUser($this->company, ['page_logistics_manage_company_settings']);

    Http::preventStrayRequests();
    Http::fake(['api.geoapify.com/v1/routing*' => Http::response(['statusCode' => 401], 401)]);

    Livewire::test(ManageCompanySettings::class)
        ->fillForm([
            'routing_provider'        => RoutingSource::GEOAPIFY->value,
            'routing_options.api_key' => GEOAPIFY_TEST_KEY,
        ])
        ->call('save')
        ->assertHasErrors(['data.routing_options.api_key']);

    $setting = CompanySetting::forCompany($this->company->id);

    expect($setting->routing_provider)->toBe(RoutingSource::MANUAL)
        ->and($setting->routing_options['api_key'] ?? null)->toBeNull();
});

it('asks for a key when the company has none and the platform has none', function () {
    FilamentHelper::actingAsCompanyUser($this->company, ['page_logistics_manage_company_settings']);

    Http::preventStrayRequests();
    Http::fake();

    Livewire::test(ManageCompanySettings::class)
        ->fillForm(['routing_provider' => RoutingSource::GEOAPIFY->value])
        ->call('save')
        ->assertHasErrors(['data.routing_options.api_key']);

    Http::assertNothingSent();
});

it('uses the platform key for a company without its own', function () {
    config(['logistics.routing.geoapify_key' => 'platformkey0123456789']);

    CompanySetting::forCompany($this->company->id)->forceFill([
        'routing_provider' => RoutingSource::GEOAPIFY,
        'routing_options'  => ['api_key' => null, 'mode' => 'drive'],
    ])->save();

    expect(RoutingSettings::sourceFor($this->company->id))->toBe(RoutingSource::GEOAPIFY)
        ->and(RoutingSettings::geoapifyKey($this->company->id))->toBe('platformkey0123456789');
});

it('falls back to hand planning when the stored key no longer decrypts', function () {
    CompanySetting::forCompany($this->company->id)->forceFill([
        'routing_provider' => RoutingSource::GEOAPIFY,
        'routing_options'  => ['api_key' => 'not-a-valid-ciphertext', 'mode' => 'drive'],
    ])->save();

    expect(RoutingSettings::sourceFor($this->company->id))->toBe(RoutingSource::MANUAL);
});

it('credits Geoapify and OpenStreetMap on the Stops tab only while Geoapify plans the routes', function () {
    FilamentHelper::actingAsCompanyUser($this->company, [
        'view_any_logistics_trip',
        'view_logistics_trip',
        'update_logistics_trip',
        'assign_logistics_shipment',
        'view_any_logistics_shipment',
    ]);

    $trip = geoapifyTrip($this->company);

    Livewire::test(StopsRelationManager::class, ['ownerRecord' => $trip, 'pageClass' => ViewTrip::class])
        ->assertDontSee('Powered by');

    useGeoapify($this->company);

    Livewire::test(StopsRelationManager::class, ['ownerRecord' => $trip->refresh(), 'pageClass' => ViewTrip::class])
        ->assertSeeHtml('href="https://www.geoapify.com/"')
        ->assertSeeHtml('href="https://www.openstreetmap.org/copyright"')
        ->assertSee('Powered by');
});

it('saves DEKA\'s Geoapify key on Integrations only after a test call passes, and prefers it over the environment', function () {
    config(['logistics.routing.geoapify_key' => 'environmentkey0123456789']);
    test()->actingAs(User::query()->where('email', 'admin@example.com')->firstOrFail());

    Http::preventStrayRequests();
    Http::fake(['api.geoapify.com/v1/routing*' => Http::response(geoapifyLegs(1))]);

    expect(RoutingSettings::platformGeoapifySource())->toBe('environment');

    IntegrationContributions::saveKey('savedkey0123456789abcdef');

    Http::assertSentCount(1);

    $raw = (string) DB::table('support_platform_integrations')->where('name', 'geoapify')->value('secrets');

    expect($raw)->not->toContain('savedkey0123456789abcdef')
        ->and(RoutingSettings::platformGeoapifySource())->toBe('saved')
        ->and(RoutingSettings::platformGeoapifyKey())->toBe('savedkey0123456789abcdef');

    CompanySetting::forCompany($this->company->id)->forceFill([
        'routing_provider' => RoutingSource::GEOAPIFY,
        'routing_options'  => ['api_key' => null, 'mode' => 'drive'],
    ])->save();

    expect(RoutingSettings::geoapifyKey($this->company->id))->toBe('savedkey0123456789abcdef');

    $this->get(Integrations::getUrl())
        ->assertOk()
        ->assertSee(__('logistics::routing.integration.title'))
        ->assertDontSee('savedkey0123456789abcdef');
});

it('saves no DEKA Geoapify key when the test call fails, and refuses anyone but a Super Admin', function () {
    test()->actingAs(User::query()->where('email', 'admin@example.com')->firstOrFail());

    Http::preventStrayRequests();
    Http::fake(['api.geoapify.com/*' => Http::response(['message' => 'Invalid apiKey'], 401)]);

    expect(fn () => IntegrationContributions::saveKey('badkey0123456789abcdef'))
        ->toThrow(ValidationException::class);

    expect(DB::table('support_platform_integrations')->where('name', 'geoapify')->exists())->toBeFalse();

    FilamentHelper::actingAsCompanyUser($this->company, ['update_logistics_trip']);

    Http::fake();

    expect(fn () => IntegrationContributions::saveKey('savedkey0123456789abcdef'))
        ->toThrow(ValidationException::class, __('support::filament/clusters/integrations.errors.not-allowed'));

    Http::assertNothingSent();
});
