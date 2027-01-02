<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Settings\TraceabilitySettings;
use Systems365\Manufacturing\Models\BillOfMaterial;
use Systems365\Manufacturing\Models\BillOfMaterialLine;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Security\Models\Role;
use Systems365\Support\Models\UOM;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Exceptions\WaterFactoryNotEnabledException;
use Systems365\WaterFactory\Filament\Clusters\Configurations\Pages\ManageSettings;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Pages\CloseoutPage;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Pages\Loading;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Pages\Setup;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Services\CompanyProvisioner;
use Systems365\WaterFactory\Services\FactoryStart;
use Systems365\WaterFactory\Services\FlowSetup;
use Systems365\WaterFactory\Services\SettingsService;
use Systems365\WaterFactory\Services\StarterCatalog;
use Systems365\WaterFactory\Support\TruckDeliveries;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

require_once __DIR__.'/../Helpers/WaterFactoryHelper.php';

/**
 * Water factory workspace skeleton (plan 11 WF-1).
 *
 * The grant and the company switch are both required. Enabling one
 * company leaves another company off. Setup is idempotent, and a user of
 * one company cannot write another company's starter products.
 */
beforeEach(function (): void {
    WaterFactoryHelper::install();
});

it('generates the water factory permission names its screens ask for', function (): void {
    // Tests grant permissions by name, so they would pass even if Shield
    // generated other names; production would then be unopenable.
    FilamentHelper::bootAdminPanel();

    $pages = collect(FilamentShield::getPages())
        ->flatMap(fn (array $page): array => array_keys($page['permissions']))
        ->all();

    expect($pages)->toContain('page_water_factory_manage_settings')
        ->and($pages)->toContain('page_water_factory_setup')
        ->and($pages)->toContain('page_water_factory_batch_release')
        ->and($pages)->toContain('page_water_factory_loading')
        ->and($pages)->toContain('page_water_factory_closeout_page')
        ->and($pages)->toContain('page_water_factory_factory_reports');

    $resources = collect(FilamentShield::getResources())
        ->flatMap(fn (array $resource): array => array_column($resource['permissions'] ?? [], 'key'))
        ->all();

    expect($resources)->toContain('submit_water_factory_shift')
        ->and($resources)->toContain('reverse_water_factory_shift')
        ->and($resources)->toContain('close_water_factory_closeout');
});

it('needs both the company grant and its own switch', function (): void {
    $company = WaterFactoryHelper::company();

    expect(WaterFactoryAccess::enabledFor($company->id))->toBeFalse();

    WaterFactoryHelper::enable($company);
    WaterFactoryAccess::flush();

    expect(WaterFactoryAccess::enabledFor($company->id))->toBeTrue();

    // A switch without the grant gives nothing: the plan decides first.
    $pluginId = DB::table('plugins')->where('name', 'water-factory')->value('id');
    DB::table('company_plugin')->where('company_id', $company->id)->where('plugin_id', $pluginId)->delete();
    PluginAccess::flush();
    WaterFactoryAccess::flush();

    expect(WaterFactoryAccess::enabledFor($company->id))->toBeFalse();
});

it('leaves another company off when one company switches the workspace on', function (): void {
    $mine = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $theirs = WaterFactoryHelper::company();

    expect(WaterFactoryAccess::enabledFor($mine->id))->toBeTrue()
        ->and(WaterFactoryAccess::enabledFor($theirs->id))->toBeFalse();
});

/*
 * Inverted 2027-01-02 (owner: "water factory should be able to work without
 * logistics or fleet ... some businesses may handle their logistics
 * externally"). It used to refuse switching on while Logistics was off.
 */
it('switches the workspace on without Logistics and sells at the gate instead of by truck', function (): void {
    $company = WaterFactoryHelper::company();

    app(CompanyProvisioner::class)->enable($company);
    WaterFactoryAccess::flush();
    WaterFactoryHelper::factory($company);

    $setting = CompanySetting::forCompany($company->id);

    expect(WaterFactoryAccess::enabledFor($company->id))->toBeTrue()
        ->and($setting->uses('truck_deliveries'))->toBeFalse()
        ->and($setting->uses('gate_sales'))->toBeTrue()
        ->and(TruckDeliveries::availableFor($company->id))->toBeFalse();

    FilamentHelper::actingAsCompanyUser($company, [
        'page_water_factory_manage_settings', 'page_water_factory_loading', 'page_water_factory_closeout_page',
    ]);

    // Truck loading and closeout run on Logistics trips: hidden without it.
    expect(Loading::canAccess())->toBeFalse()
        ->and(CloseoutPage::canAccess())->toBeFalse();

    // The gate set-up keeps own trucks off, and asking for trucks is refused.
    expect(app(FlowSetup::class)->applyPreset($company, 'gate')->uses('truck_deliveries'))->toBeFalse();
    expect(fn () => app(FlowSetup::class)->apply($company, ['truck_deliveries' => true]))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.needs-logistics'));
});

it('tracks truck deliveries through Logistics once Logistics is on', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());

    FilamentHelper::actingAsCompanyUser($company, ['page_water_factory_manage_settings', 'page_water_factory_loading']);

    expect(TruckDeliveries::usedBy($company->id))->toBeTrue()
        ->and(Loading::canAccess())->toBeTrue();
});

it('opens settings only with the grant and the page permission, even while the workspace is off', function (): void {
    $company = WaterFactoryHelper::company();

    FilamentHelper::actingAsCompanyUser($company, []);

    expect(ManageSettings::canAccess())->toBeFalse();

    FilamentHelper::actingAsCompanyUser($company, ['page_water_factory_manage_settings']);

    expect(ManageSettings::canAccess())->toBeTrue()
        ->and(Setup::canAccess())->toBeFalse();
});

it('opens setup only after the company switches the workspace on', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());

    FilamentHelper::actingAsCompanyUser($company, ['page_water_factory_setup']);
    WaterFactoryAccess::flush();

    expect(Setup::canAccess())->toBeTrue();

    WaterFactoryHelper::disable($company);
    WaterFactoryAccess::flush();

    expect(Setup::canAccess())->toBeFalse();
});

it('switches lots on for the company and leaves the gate sachet off hold when creating starter products', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());

    WaterFactoryHelper::factory($company);
    FilamentHelper::actingAsCompanyUser($company, ['page_water_factory_setup', 'page_water_factory_manage_settings']);

    app(FlowSetup::class)->applyPreset($company, 'gate');
    app(StarterCatalog::class)->ensure($company);

    $lotsOn = app(CompanyContext::class)->runFor($company->id, function (): bool {
        $settings = app(TraceabilitySettings::class);
        $settings->refresh();

        return $settings->enable_lots_serial_numbers;
    });

    $sachet = Product::withoutGlobalScopes()->where('company_id', $company->id)->where('name', StarterCatalog::SACHET)->first();

    expect($lotsOn)->toBeTrue()
        ->and((bool) $sachet->requires_release)->toBeFalse();
});

it('creates the starter products once and keeps the sachet on hold lots', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());

    FilamentHelper::actingAsCompanyUser($company, ['page_water_factory_setup']);

    $first = app(StarterCatalog::class)->ensure($company);
    $second = app(StarterCatalog::class)->ensure($company);

    $names = Product::withoutGlobalScopes()
        ->where('company_id', $company->id)
        ->whereIn('name', [
            StarterCatalog::SACHET,
            StarterCatalog::FILM,
            StarterCatalog::PACKING,
            StarterCatalog::LABEL,
        ])
        ->pluck('name')
        ->sort()
        ->values();

    expect($first)->toHaveCount(4)
        ->and($second)->toHaveCount(4)
        ->and($names)->toHaveCount(4);

    $sachet = Product::withoutGlobalScopes()
        ->where('company_id', $company->id)
        ->where('name', StarterCatalog::SACHET)
        ->first();

    $bag = UOM::query()->where('name', StarterCatalog::BAG_UOM)->first();

    expect($sachet?->requires_release)->toBeTrue()
        ->and($sachet?->tracking?->value)->toBe('lot')
        ->and($bag)->not->toBeNull()
        ->and(abs((float) $bag->factor - (1 / 30)))->toBeLessThan(0.0000001);
});

it('refuses starter products for another company', function (): void {
    $mine = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $theirs = WaterFactoryHelper::enable(WaterFactoryHelper::company());

    FilamentHelper::actingAsCompanyUser($mine, ['page_water_factory_setup']);

    expect(fn () => app(StarterCatalog::class)->ensure($theirs))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.other-company'));

    expect(Product::withoutGlobalScopes()->where('company_id', $theirs->id)->where('name', StarterCatalog::SACHET)->exists())
        ->toBeFalse();
});

it('refuses starter products while the workspace is off', function (): void {
    $company = WaterFactoryHelper::company();

    FilamentHelper::actingAsCompanyUser($company, ['page_water_factory_setup']);

    expect(fn () => app(StarterCatalog::class)->ensure($company))
        ->toThrow(WaterFactoryNotEnabledException::class);

    expect(Product::withoutGlobalScopes()->where('company_id', $company->id)->where('name', StarterCatalog::SACHET)->exists())
        ->toBeFalse();
});

it('saves lot prefix, shift names and the QC list on the company row', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());

    FilamentHelper::actingAsCompanyUser($company, ['page_water_factory_manage_settings']);

    $setting = app(SettingsService::class)->save($company, [
        'lot_prefix'      => 'bsw',
        'shift_names'     => ['morning', 'night'],
        'checklist_items' => ['seal-test', 'tds'],
    ]);

    expect($setting->lot_prefix)->toBe('BSW')
        ->and($setting->shiftNames())->toBe(['morning', 'night'])
        ->and($setting->checklistItems())->toBe(['seal-test', 'tds']);
});

it('runs setup from the page without creating a second copy', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());

    FilamentHelper::actingAsCompanyUser($company, ['page_water_factory_setup']);

    Livewire::test(Setup::class)
        ->assertOk()
        ->callAction('create');

    Livewire::test(Setup::class)
        ->assertOk()
        ->callAction('create');

    expect(Product::withoutGlobalScopes()->where('company_id', $company->id)->where('name', StarterCatalog::SACHET)->count())
        ->toBe(1);
});

it('runs the daily check only where the plugin is installed', function (): void {
    // DEKAERP-2V: scheduled everywhere, it failed each morning on an
    // installation without the factory's tables.
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event): bool => str_contains((string) $event->command, 'water-factory:monitor'));

    expect($event)->not->toBeNull()
        ->and($event->filtersPass(app()))->toBeTrue();

    $plugins = Package::$plugins;

    try {
        Package::$plugins = collect($plugins)->except('water-factory');

        expect($event->filtersPass(app()))->toBeFalse();
    } finally {
        Package::$plugins = $plugins;
    }
});

it('makes the sachet recipe on setup and fills only prices that are still empty', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());

    FilamentHelper::actingAsCompanyUser($company, ['page_water_factory_setup']);

    [$sachet, $film, $packing, $label] = app(StarterCatalog::class)->ensure($company, [
        'sachet_price'    => 12,
        'film_cost'       => 45,
        'film_kg_per_bag' => 0.12,
    ]);

    $bom = BillOfMaterial::withoutGlobalScopes()
        ->where('company_id', $company->id)
        ->where('product_id', $sachet->id)
        ->first();

    $lines = BillOfMaterialLine::withoutGlobalScopes()
        ->where('bill_of_material_id', $bom?->id)
        ->pluck('quantity', 'product_id');

    expect($bom)->not->toBeNull()
        ->and((float) $lines[$film->id])->toBe(0.12)
        ->and((float) $lines[$packing->id])->toBe((float) StarterCatalog::DEFAULT_PACKING_PER_BAG)
        ->and((float) $lines[$label->id])->toBe((float) StarterCatalog::DEFAULT_LABELS_PER_BAG)
        ->and((float) $sachet->fresh()->price)->toBe(12.0)
        ->and((float) $film->fresh()->cost)->toBe(45.0);

    app(StarterCatalog::class)->ensure($company, ['sachet_price' => 20, 'film_kg_per_bag' => 1]);

    expect((float) $sachet->fresh()->price)->toBe(12.0)
        ->and(BillOfMaterial::withoutGlobalScopes()->where('company_id', $company->id)->where('product_id', $sachet->id)->count())->toBe(1);
});

it('starts the water factory in one step for a Super Admin and refuses anyone else', function (): void {
    $company = WaterFactoryHelper::company();
    $pluginId = DB::table('plugins')->where('name', 'water-factory')->value('id');
    DB::table('company_plugin')->where('company_id', $company->id)->where('plugin_id', $pluginId)->delete();
    PluginAccess::flush();
    WaterFactoryAccess::flush();

    FilamentHelper::actingAsCompanyUser($company, ['page_water_factory_setup']);

    expect(fn () => app(FactoryStart::class)->start($company))
        ->toThrow(AuthorizationException::class);

    expect(CompanySetting::forCompany($company->id)->is_enabled)->toBeFalsy();

    $user = FilamentHelper::actingAs();
    $role = collect(Role::getSuperAdminRoleNames())
        ->map(fn (string $name) => Role::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first())
        ->filter()
        ->first();
    expect($role)->not->toBeNull();
    $user->assignRole($role);
    $user->unsetRelation('roles');
    Auth::guard('web')->setUser($user);

    app(FactoryStart::class)->start($company);
    WaterFactoryAccess::flush();

    expect(DB::table('company_plugin')->where('company_id', $company->id)->where('plugin_id', $pluginId)->exists())->toBeTrue()
        ->and(WaterFactoryAccess::enabledFor($company->id))->toBeTrue()
        ->and(Product::withoutGlobalScopes()->where('company_id', $company->id)->where('name', StarterCatalog::SACHET)->exists())->toBeTrue();
});
