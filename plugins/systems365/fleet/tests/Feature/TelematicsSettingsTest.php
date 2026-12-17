<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Systems365\Fleet\Enums\TelematicsProvider;
use Systems365\Fleet\Filament\Clusters\Configurations\Pages\ManageSettings;
use Systems365\Fleet\Models\CompanySetting;
use Systems365\Fleet\Models\Vehicle;

require_once __DIR__.'/../Helpers/FleetHelper.php';

/**
 * Fleet plan T2-T5 on Fleet settings: the PILOT version choice, a connection
 * test before a GPS connection is saved, the address rules, and "Sync now"
 * for every platform.
 */
beforeEach(function () {
    FleetHelper::install();
    Cache::flush();
});

it('saves a PILOT v3 connection only after its connection test passes', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser([$company], ['page_fleet_manage_settings']);

    Http::fake(['pilot-gps.africa/api/v3/auth/token' => Http::response(['token' => 't', 'expires_in' => 3600, 'node_id' => 0])]);

    Livewire::test(ManageSettings::class)
        ->fillForm([
            'telematics_provider'            => TelematicsProvider::PILOT->value,
            'telematics_options.api_version' => 'v3',
            'telematics_server'              => 'https://pilot-gps.africa/login',
            'telematics_username'            => 'fleet-user',
            'telematics_password'            => 'fleet-secret',
            'booking_no_show_minutes'        => 60,
        ])
        ->call('save');

    $setting = CompanySetting::forCompany($company->id);

    expect($setting->exists)->toBeTrue()
        ->and($setting->telematics_options['api_version'])->toBe('v3')
        ->and($setting->telematics_username)->toBe('fleet-user');
});

it('saves nothing when the connection test fails', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser([$company], ['page_fleet_manage_settings']);

    Http::fake(['pilot-gps.africa/*' => Http::response(['code' => 1, 'msg' => 'Invalid username or password'], 401)]);

    Livewire::test(ManageSettings::class)
        ->fillForm([
            'telematics_provider'            => TelematicsProvider::PILOT->value,
            'telematics_options.api_version' => 'v3',
            'telematics_server'              => 'https://pilot-gps.africa',
            'telematics_username'            => 'fleet-user',
            'telematics_password'            => 'wrong',
            'booking_no_show_minutes'        => 60,
        ])
        ->call('save')
        ->assertNotified(__('fleet::filament/clusters/configurations/pages/manage-settings.notifications.connection-failed'));

    expect(CompanySetting::forCompany($company->id)->telematics_provider)->toBeNull();
});

it('refuses a PILOT v3 link that is not one of PILOT\'s servers, before any request', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser([$company], ['page_fleet_manage_settings']);
    Http::fake();

    Livewire::test(ManageSettings::class)
        ->fillForm([
            'telematics_provider'            => TelematicsProvider::PILOT->value,
            'telematics_options.api_version' => 'v3',
            'telematics_server'              => 'https://pilot-gps.africa.attacker.test',
            'telematics_username'            => 'fleet-user',
            'telematics_password'            => 'fleet-secret',
            'booking_no_show_minutes'        => 60,
        ])
        ->call('save')
        ->assertNotified(__('fleet::filament/clusters/configurations/pages/manage-settings.notifications.connection-failed'));

    Http::assertNothingSent();
    expect(CompanySetting::forCompany($company->id)->telematics_provider)->toBeNull();
});

it('refuses a PILOT v2 server that resolves to a private address', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser([$company], ['page_fleet_manage_settings']);
    Http::fake();

    Livewire::test(ManageSettings::class)
        ->fillForm([
            'telematics_provider'     => TelematicsProvider::PILOT->value,
            'telematics_server'       => 'https://localtest.me',
            'telematics_username'     => 'fleet-user',
            'telematics_password'     => 'fleet-secret',
            'booking_no_show_minutes' => 60,
        ])
        ->call('save');

    Http::assertNothingSent();
    expect(CompanySetting::forCompany($company->id)->telematics_provider)->toBeNull();
});

it('saves the other settings without calling the GPS platform', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $setting = CompanySetting::forCompany($company->id);
    $setting->forceFill([
        'telematics_provider' => TelematicsProvider::PILOT,
        'telematics_server'   => 'https://africa.pilot-gps.com',
        'telematics_username' => 'fleet-user',
        'telematics_password' => 'fleet-secret',
        'telematics_options'  => ['node' => 1],
    ])->save();

    FilamentHelper::actingAsCompanyUser([$company], ['page_fleet_manage_settings']);
    Http::fake();

    Livewire::test(ManageSettings::class)
        ->fillForm(['booking_max_hours' => 48])
        ->call('save')
        ->assertNotified(__('fleet::filament/clusters/configurations/pages/manage-settings.notifications.saved'));

    Http::assertNothingSent();
    expect(CompanySetting::forCompany($company->id)->booking_max_hours)->toBe(48);
});

it('offers Sync now for every platform and brings the vehicles in', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $setting = CompanySetting::forCompany($company->id);
    $setting->forceFill([
        'telematics_provider' => TelematicsProvider::PROTRACK365,
        'telematics_username' => 'fleet-user',
        'telematics_password' => 'fleet-secret',
    ])->save();

    FilamentHelper::actingAsCompanyUser([$company], ['page_fleet_manage_settings']);

    Http::fake([
        'api.protrack365.com/api/authorization*' => Http::response(['code' => 0, 'record' => ['access_token' => 't', 'expires_in' => 7200]]),
        'api.protrack365.com/api/device/list*'   => Http::response(['code' => 0, 'record' => [['imei' => '868120000000001', 'devicename' => 'Van', 'platenumber' => 'GE-5-26']]]),
        'api.protrack365.com/api/track*'         => Http::response(['code' => 0, 'record' => [['imei' => '868120000000001', 'latitude' => 5.55, 'longitude' => -0.2, 'gpstime' => now()->getTimestamp()]]]),
    ]);

    Livewire::test(ManageSettings::class)
        ->assertActionVisible('telematics_sync')
        ->callAction('telematics_sync');

    $vehicle = Vehicle::withoutGlobalScopes()->where('company_id', $company->id)->where('registration_no', 'GE-5-26')->first();

    expect($vehicle)->not->toBeNull()
        ->and($vehicle->is_bookable)->toBeFalse()
        ->and($vehicle->telematics_device_ref)->toBe('868120000000001');
});
