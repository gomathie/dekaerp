<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Fleet\Enums\TelematicsProvider;
use Systems365\Fleet\Filament\Clusters\Configurations\Pages\ManageSettings;
use Systems365\Fleet\Filament\Clusters\Configurations\Resources\VehicleTypeResource\Pages\ManageVehicleTypes;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource\Pages\ListVehicles;
use Systems365\Fleet\Models\CompanySetting;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\PluginManager\Support\PluginAccess;

require_once __DIR__.'/../Helpers/FleetHelper.php';

/**
 * Fleet as its own module (F0, docs/completed/fleet-plan.md; user,
 * 2026-12-10: sold apart from Logistics, included in every Logistics plan).
 */
beforeEach(function () {
    FleetHelper::install();

    URL::resolveMissingNamedRoutesUsing(fn (): string => '#');
});

it('generates the fleet permission names its screens ask for', function () {
    // Tests grant permissions by name, so they would pass even if Shield
    // generated other names; production would then be unopenable.
    FilamentHelper::bootAdminPanel();

    $pages = collect(FilamentShield::getPages())
        ->flatMap(fn (array $page): array => array_keys($page['permissions']))
        ->all();

    $resources = collect(FilamentShield::getResources())
        ->flatMap(fn (array $resource): array => array_column($resource['permissions'] ?? [], 'key'))
        ->all();

    expect($pages)->toContain('page_fleet_manage_settings')
        ->and($resources)->toContain('view_any_fleet_vehicle')
        ->and($resources)->toContain('view_any_fleet_driver')
        ->and($resources)->toContain('view_any_fleet_vehicle::type');
});

it('needs both the company grant and its own switch', function () {
    $company = FleetHelper::company();

    expect(FleetAccess::enabledFor($company->id))->toBeFalse();

    FleetHelper::enable($company);
    FleetAccess::flush();

    expect(FleetAccess::enabledFor($company->id))->toBeTrue();

    // A switch without the grant gives nothing: the plan decides first.
    $pluginId = DB::table('plugins')->where('name', 'fleet')->value('id');
    DB::table('company_plugin')->where('company_id', $company->id)->where('plugin_id', $pluginId)->delete();
    PluginAccess::flush();
    FleetAccess::flush();

    expect(FleetAccess::enabledFor($company->id))->toBeFalse();
});

it('hides the vehicles list from a company that switched fleet off', function () {
    // Checked before any screen is opened in this test: each request starts
    // with fresh answers, and a Livewire call here would not.
    $company = FleetHelper::enable(FleetHelper::company());
    FleetHelper::disable($company);
    FleetAccess::flush();

    FilamentHelper::actingAsCompanyUser($company, ['view_any_fleet_vehicle', 'create_fleet_vehicle']);

    expect(Gate::allows('viewAny', Vehicle::class))->toBeFalse()
        ->and(Gate::allows('create', Vehicle::class))->toBeFalse()
        ->and(VehicleResource::canAccess())->toBeFalse();

    FleetHelper::enable($company);
    FleetAccess::flush();

    expect(Gate::allows('viewAny', Vehicle::class))->toBeTrue();
});

it('opens the settings page only with its permission', function () {
    $company = FleetHelper::company();

    FilamentHelper::actingAsCompanyUser($company, []);

    expect(ManageSettings::canAccess())->toBeFalse();

    FilamentHelper::actingAsCompanyUser($company, ['page_fleet_manage_settings']);

    expect(ManageSettings::canAccess())->toBeTrue();
});

it('never sends the stored GPS username or password to the browser', function () {
    $company = FleetHelper::enable(FleetHelper::company());

    $setting = CompanySetting::forCompany($company->id);
    $setting->forceFill([
        'telematics_provider' => TelematicsProvider::PILOT,
        'telematics_server'   => 'https://africa.pilot-gps.com',
        'telematics_username' => 'fleet-user',
        'telematics_password' => 'secret-password-123',
    ])->save();

    FilamentHelper::actingAsCompanyUser($company, ['page_fleet_manage_settings']);

    $page = Livewire::test(ManageSettings::class)->assertOk();

    expect(json_encode($page->get('data')))
        ->not->toContain('fleet-user')
        ->not->toContain('secret-password-123');

    // Saving with the credential fields left empty keeps what is stored.
    $page->call('save');

    $fresh = CompanySetting::forCompany($company->id);

    expect($fresh->telematics_username)->toBe('fleet-user')
        ->and($fresh->telematics_password)->toBe('secret-password-123');
});

it('works without logistics installed', function () {
    expect(DB::table('plugins')->where('name', 'logistics')->where('is_installed', true)->exists())->toBeFalse();

    $company = FleetHelper::enable(FleetHelper::company());

    FilamentHelper::actingAsCompanyUser($company, ['view_any_fleet_vehicle']);

    Livewire::test(ListVehicles::class)->assertOk();
});

it('keeps old vehicle and driver addresses working with a permanent redirect into Fleet', function () {
    // Bookmarks and emailed links from before F0 point at /admin/logistics/fleet.
    $this->get('/admin/logistics/fleet/vehicles')->assertStatus(301)->assertRedirect('/admin/fleet/vehicles');
    $this->get('/admin/logistics/fleet/drivers/3/edit?tab=a')->assertStatus(301)->assertRedirect('/admin/fleet/drivers/3/edit?tab=a');
    $this->get('/admin/logistics/configurations/vehicle-types')->assertStatus(301)->assertRedirect('/admin/fleet/configurations/vehicle-types');
});

it('renders the vehicle types list for users with the fleet permission', function () {
    // Moved from Logistics' ScreensTest in F0, with the new permission name.
    FilamentHelper::actingAsCompanyUser(FleetHelper::company(), ['view_any_fleet_vehicle::type']);

    Livewire::test(ManageVehicleTypes::class)->assertOk();
});

it('saves the company\'s booking rules from the settings page, within their limits (Fleet plan B5)', function () {
    $company = FleetHelper::enable(FleetHelper::company());

    FilamentHelper::actingAsCompanyUser($company, ['page_fleet_manage_settings']);

    Livewire::test(ManageSettings::class)
        ->fillForm(['booking_no_show_minutes' => 5])
        ->call('save')
        ->assertHasFormErrors(['booking_no_show_minutes']);

    Livewire::test(ManageSettings::class)
        ->fillForm([
            'booking_auto_approve_hours' => 4,
            'booking_max_hours'          => 48,
            'booking_no_show_minutes'    => 90,
            'booking_sms'                => true,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $setting = CompanySetting::forCompany($company->id);

    expect($setting->booking_auto_approve_hours)->toBe(4)
        ->and($setting->booking_max_hours)->toBe(48)
        ->and($setting->booking_no_show_minutes)->toBe(90)
        ->and($setting->booking_sms)->toBeTrue();
});
