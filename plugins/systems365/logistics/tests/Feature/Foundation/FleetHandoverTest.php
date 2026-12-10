<?php

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Models\CompanySetting as FleetSetting;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Services\CompanyProvisioner as FleetProvisioner;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Logistics\Models\Trip;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

/**
 * Vehicles, drivers and GPS settings left Logistics for the Fleet module
 * (F0, docs/planned/03-fleet-plan.md; user, 2026-12-10).
 */
beforeEach(function () {
    LogisticsHelper::install();
});

it('installs fleet with logistics and switches it on with logistics', function () {
    expect(DB::table('plugins')->where('name', 'fleet')->where('is_installed', true)->exists())->toBeTrue();

    $company = LogisticsHelper::enable(LogisticsHelper::company());
    FleetAccess::flush();

    expect(FleetAccess::enabledFor($company->id))->toBeTrue();
});

it('keeps fleet on while logistics is on for the company', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());

    expect(fn () => app(FleetProvisioner::class)->disable($company))
        ->toThrow(ValidationException::class, __('fleet::exceptions.logistics-needs-fleet'));

    LogisticsHelper::disable($company);
    app(FleetProvisioner::class)->disable($company);
    FleetAccess::flush();

    expect(FleetAccess::enabledFor($company->id))->toBeFalse();
});

it('still reaches a vehicle\'s trips from logistics', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);

    expect($vehicle->trips()->getRelated())->toBeInstanceOf(Trip::class)
        ->and($vehicle->trips()->getForeignKeyName())->toBe('vehicle_id');
});

it('hands each company\'s switch, GPS settings, grant, plan and role permissions to fleet', function () {
    $company = LogisticsHelper::company();

    // The state of a server before F0: Logistics on with GPS settings, no
    // Fleet row, no Fleet grant, a plan with Logistics only, a role holding
    // the old vehicle permission.
    DB::table('logistics_company_settings')->updateOrInsert(['company_id' => $company->id], [
        'is_enabled'          => true,
        'enabled_at'          => now(),
        'telematics_provider' => 'pilot',
        'telematics_server'   => 'https://africa.pilot-gps.com',
        'telematics_username' => Crypt::encryptString('gps-user'),
        'telematics_password' => Crypt::encryptString('gps-secret'),
        'created_at'          => now(),
        'updated_at'          => now(),
    ]);
    DB::table('fleet_company_settings')->where('company_id', $company->id)->delete();

    $fleetId = DB::table('plugins')->where('name', 'fleet')->value('id');
    DB::table('company_plugin')->where('company_id', $company->id)->where('plugin_id', $fleetId)->delete();

    $planId = DB::table('platform_billing_plans')->insertGetId([
        'name'             => 'Handover test',
        'code'             => 'handover-test',
        'included_plugins' => json_encode(['sales', 'logistics']),
        'created_at'       => now(),
        'updated_at'       => now(),
    ]);

    $oldId = DB::table('permissions')->where('name', 'view_any_logistics_vehicle')->where('guard_name', 'web')->value('id')
        ?? DB::table('permissions')->insertGetId(['name' => 'view_any_logistics_vehicle', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
    $roleId = DB::table('roles')->insertGetId(['name' => 'Handover dispatcher', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('role_has_permissions')->insert(['permission_id' => $oldId, 'role_id' => $roleId]);

    $migration = require __DIR__.'/../../../database/migrations/2026_12_10_000002_hand_vehicles_to_fleet.php';
    $migration->up();
    $migration->up(); // idempotent

    $setting = FleetSetting::forCompany($company->id);

    expect($setting->is_enabled)->toBeTrue()
        ->and($setting->telematics_server)->toBe('https://africa.pilot-gps.com')
        ->and($setting->telematics_username)->toBe('gps-user')
        ->and($setting->telematics_password)->toBe('gps-secret')
        ->and(DB::table('fleet_company_settings')->where('company_id', $company->id)->count())->toBe(1);

    // The credentials now live in one place only.
    expect(DB::table('logistics_company_settings')->where('company_id', $company->id)->value('telematics_password'))->toBeNull();

    expect(DB::table('company_plugin')->where('company_id', $company->id)->where('plugin_id', $fleetId)->exists())->toBeTrue();

    expect(json_decode(DB::table('platform_billing_plans')->where('id', $planId)->value('included_plugins'), true))
        ->toBe(['sales', 'logistics', 'fleet']);

    $newId = DB::table('permissions')->where('name', 'view_any_fleet_vehicle')->where('guard_name', 'web')->value('id');

    expect($newId)->not->toBeNull()
        ->and(DB::table('role_has_permissions')->where('role_id', $roleId)->where('permission_id', $newId)->exists())->toBeTrue();
});

it('lists the handover migration and leaves the vehicle tables in place', function () {
    expect(Schema::hasTable('logistics_vehicles'))->toBeTrue()
        ->and(Schema::hasTable('fleet_company_settings'))->toBeTrue()
        ->and(file_get_contents(__DIR__.'/../../../src/LogisticsServiceProvider.php'))
        ->toContain("'2026_12_10_000002_hand_vehicles_to_fleet'");
});
