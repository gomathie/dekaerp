<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Systems365\Logistics\Filament\Clusters\Configurations;
use Systems365\Logistics\Filament\Clusters\Configurations\Pages\ManageCompanySettings;
use Systems365\Logistics\Models\CompanySetting;
use Systems365\Logistics\Models\ServiceType;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';

beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('logistics');
    PluginAccess::flush();
    LogisticsAccess::flush();
});

it('requires both the plugin entitlement and the Logistics company activation for policies', function (): void {
    $company = Company::factory()->create();
    $user = CompanyHelper::actingAsCompanyUser($company, ['view_any_logistics_shipment']);
    $plugin = Plugin::query()->where('name', 'logistics')->firstOrFail();
    $setting = CompanySetting::forCompany((int) $company->getKey());
    $setting->forceFill(['is_enabled' => true])->save();
    LogisticsAccess::flush();

    expect(PluginEntitlement::enabledForCompany('logistics', (int) $company->getKey()))->toBeTrue()
        ->and(Gate::forUser($user)->allows('viewAny', Shipment::class))->toBeTrue();

    DB::table('company_plugin')
        ->where('company_id', $company->getKey())
        ->where('plugin_id', $plugin->getKey())
        ->delete();
    PluginAccess::flush();
    LogisticsAccess::flush();

    expect(Gate::forUser($user)->allows('viewAny', Shipment::class))->toBeFalse();
});

/**
 * U136 (investor demo dry run, 2026-12-10): configuration stays open before
 * the company switches Logistics on (that is where it is switched on), but a
 * company without the Logistics grant must not see or change it.
 */
it('opens configuration before the switch only for a company granted logistics', function (): void {
    $company = Company::factory()->create();
    $user = CompanyHelper::actingAsCompanyUser($company, [
        'view_any_logistics_service::type',
        'create_logistics_service::type',
        'update_logistics_service::type',
        'page_logistics_manage_company_settings',
    ]);
    $plugin = Plugin::query()->where('name', 'logistics')->firstOrFail();
    $own = ServiceType::factory()->create(['company_id' => $company->getKey()]);

    expect(LogisticsAccess::enabledFor((int) $company->getKey()))->toBeFalse()
        ->and(Configurations::canAccess())->toBeTrue()
        ->and(ManageCompanySettings::canAccess())->toBeTrue()
        ->and(Gate::forUser($user)->allows('viewAny', ServiceType::class))->toBeTrue()
        ->and(Gate::forUser($user)->allows('create', ServiceType::class))->toBeTrue()
        ->and(Gate::forUser($user)->allows('update', $own))->toBeTrue();

    DB::table('company_plugin')
        ->where('company_id', $company->getKey())
        ->where('plugin_id', $plugin->getKey())
        ->delete();
    PluginAccess::flush();

    expect(Configurations::canAccess())->toBeFalse()
        ->and(ManageCompanySettings::canAccess())->toBeFalse()
        ->and(Gate::forUser($user)->allows('viewAny', ServiceType::class))->toBeFalse()
        ->and(Gate::forUser($user)->allows('create', ServiceType::class))->toBeFalse()
        ->and(Gate::forUser($user)->allows('update', $own))->toBeFalse();
});
