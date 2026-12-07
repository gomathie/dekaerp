<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Systems365\CustomerMessage\Filament\Pages\ManageSettings;
use Systems365\CustomerMessage\Filament\Resources\MessageResource;
use Systems365\CustomerMessage\Models\CompanySetting;
use Systems365\CustomerMessage\Services\CompanyProvisioner;
use Systems365\CustomerMessage\Support\CustomerMessageAccess;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\Role;
use Systems365\Security\Services\RoleTemplateProvisioner;

require_once __DIR__.'/../Helpers/CustomerMessageHelper.php';

beforeEach(function (): void {
    CustomerMessageHelper::install();
    FilamentHelper::bootAdminPanel();
});

/**
 * Shield must generate the name the settings page checks, or the page opens
 * for nobody in production while tests that grant it by hand stay green.
 */
it('generates the settings page permission the page checks', function () {
    $generated = collect(FilamentShield::getPages())
        ->flatMap(fn (array $page): array => array_keys($page['permissions']))
        ->all();

    expect($generated)->toContain(CustomerMessageAccess::SETTINGS_PERMISSION);
});

/**
 * Inverted on purpose, 2026-12-07 (user: customer messages merged into
 * Contacts, every company). This test was "is off for a company until
 * someone switches it on". There is no switch and no module grant any more:
 * a company that was only just created, with no settings row, has messages.
 */
it('is there for every company, with no switch and no module grant', function () {
    $company = CustomerMessageHelper::company();
    $user = CustomerMessageHelper::sender($company);

    expect(DB::table('customer_messages_company_settings')->where('company_id', $company->id)->exists())->toBeFalse()
        ->and(PluginEntitlement::isExempt('customer-messages'))->toBeTrue()
        ->and(PluginEntitlement::enabledForCompany('customer-messages', $company->id))->toBeTrue()
        ->and(CustomerMessageAccess::enabledFor($company->id))->toBeTrue()
        ->and(CustomerMessageAccess::allows($user, $company->id, 'create'))->toBeTrue()
        ->and(MessageResource::canViewAny())->toBeTrue();
});

/**
 * Production never installed the module, and a deploy runs only `migrate`
 * and `erp:sync-permissions`. The pages, the unsubscribe link and the
 * tables must therefore exist with no row in `plugins`.
 */
it('works without being installed as a plugin', function () {
    expect(Package::isPluginInstalled('customer-messages'))->toBeFalse()
        ->and(DB::table('plugins')->where('name', 'customer-messages')->exists())->toBeFalse()
        ->and(Route::has(MessageResource::getRouteBaseName().'.create'))->toBeTrue()
        ->and(Route::has('customer-messages.unsubscribe.store'))->toBeTrue()
        ->and(DB::getSchemaBuilder()->hasTable('customer_messages_messages'))->toBeTrue()
        ->and(DB::getSchemaBuilder()->hasTable('customer_messages_opt_outs'))->toBeTrue();
});

it('refuses when there is no company', function () {
    $user = CustomerMessageHelper::sender(CustomerMessageHelper::company());

    expect(CustomerMessageAccess::enabledFor(null))->toBeFalse()
        ->and(CustomerMessageAccess::allows($user, null, 'send'))->toBeFalse();
});

/**
 * Renamed 2026-12-07 from "needs the permission as well as the company
 * switch": the switch is gone, the permission is still required.
 */
it('still needs the permission for each thing a user does', function () {
    $company = CustomerMessageHelper::company();
    $user = CustomerMessageHelper::sender($company, ['view_any_customer_message_message']);

    expect(CustomerMessageAccess::allows($user, $company->id, 'view_any'))->toBeTrue()
        ->and(CustomerMessageAccess::allows($user, $company->id, 'create'))->toBeFalse()
        ->and(CustomerMessageAccess::allows($user, $company->id, 'send'))->toBeFalse();
});

/**
 * A role is global, so holding the permission is true for every company id.
 * Membership is the tenant boundary.
 */
it('refuses a user for a company they are not a member of, even with the permission', function () {
    $own = CustomerMessageHelper::company();
    $other = CustomerMessageHelper::company();
    $user = CustomerMessageHelper::sender($own);

    expect(CustomerMessageAccess::allows($user, $own->id, 'send'))->toBeTrue()
        ->and(CustomerMessageAccess::allows($user, $other->id, 'send'))->toBeFalse()
        ->and(CustomerMessageAccess::mayManageSettings($user, $other->id))->toBeFalse();
});

/**
 * A Company Admin needs no message permission of their own, but only in a
 * company they are a member of: the role itself is true for every id.
 */
it('lets a company administrator send in their own company only', function () {
    $own = CustomerMessageHelper::company();
    $other = CustomerMessageHelper::company();
    $admin = CustomerMessageHelper::sender($own, []);
    $admin->assignRole(Role::findOrCreate(Role::COMPANY_ADMIN, 'web'));

    expect(CustomerMessageAccess::allows($admin, $own->id, 'send'))->toBeTrue()
        ->and(CustomerMessageAccess::mayManageSettings($admin, $own->id))->toBeTrue()
        ->and(CustomerMessageAccess::allows($admin, $other->id, 'send'))->toBeFalse()
        ->and(CustomerMessageAccess::mayManageSettings($admin, $other->id))->toBeFalse();
});

/**
 * Inverted on purpose, 2026-12-07 (user: merged into Contacts, every
 * company). This test was "lets someone with the settings permission switch
 * messages on and off for their company". The page keeps only the line
 * added to every SMS; nothing can switch messages off.
 */
it('keeps only the SMS line on the settings page, with nothing to switch off', function () {
    $company = CustomerMessageHelper::company();
    CompanyHelper::actingAsCompanyUser($company, [CustomerMessageAccess::SETTINGS_PERMISSION]);

    Livewire::test(ManageSettings::class)
        ->assertActionDoesNotExist('enable')
        ->assertActionDoesNotExist('disable')
        ->set('data.sms_footer', 'To stop, call 024 000 0000')
        ->call('save');

    expect(CompanySetting::forCompany($company->id)->sms_footer)->toBe('To stop, call 024 000 0000')
        ->and(method_exists(CompanyProvisioner::class, 'disable'))->toBeFalse()
        ->and(CustomerMessageAccess::enabledFor($company->id))->toBeTrue();
});

it('does not open the settings page without the permission', function () {
    $company = CustomerMessageHelper::company();
    CustomerMessageHelper::sender($company);

    expect(ManageSettings::canAccess())->toBeFalse();
});

it('gives the Sales Manager template messages without delete', function () {
    $provisioner = app(RoleTemplateProvisioner::class);
    $template = RoleTemplateProvisioner::TEMPLATES['Sales Manager'];

    expect($provisioner->grants($template, 'view_any_customer_message_message'))->toBeTrue()
        ->and($provisioner->grants($template, 'create_customer_message_message'))->toBeTrue()
        ->and($provisioner->grants($template, 'send_customer_message_message'))->toBeTrue()
        ->and($provisioner->grants($template, 'delete_customer_message_message'))->toBeFalse();
});

/**
 * The 2026-12-07 migration: an installation that knew messages as a module
 * loses the stale Plugins row, and its existing Sales Manager role gets the
 * message permissions once, even where Shield has not generated them yet.
 */
it('drops the old module row and gives an existing Sales Manager role messages once', function () {
    DB::table('plugins')->insert([
        'name'         => 'customer-messages',
        'is_installed' => false,
        'is_active'    => false,
        'created_at'   => now(),
        'updated_at'   => now(),
    ]);

    $role = Role::findOrCreate('Sales Manager', 'web');
    $messagePermissionIds = DB::table('permissions')->whereIn('name', CustomerMessageAccess::PERMISSIONS)->pluck('id');
    DB::table('role_has_permissions')->whereIn('permission_id', $messagePermissionIds)->delete();
    DB::table('permissions')->whereIn('id', $messagePermissionIds)->delete();

    $migration = require __DIR__.'/../../database/migrations/2026_12_07_000001_make_customer_messages_part_of_contacts.php';
    $migration->up();

    $held = DB::table('role_has_permissions')
        ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
        ->where('role_has_permissions.role_id', $role->id)
        ->where('permissions.name', 'like', '%customer\_message%')
        ->pluck('permissions.name')
        ->sort()
        ->values()
        ->all();

    expect(DB::table('plugins')->where('name', 'customer-messages')->exists())->toBeFalse()
        ->and($held)->toBe([
            'create_customer_message_message',
            'page_customer_message_manage_settings',
            'send_customer_message_message',
            'update_customer_message_message',
            'view_any_customer_message_message',
            'view_customer_message_message',
        ]);

    // A second run adds nothing and fails on nothing.
    $migration->up();

    expect(DB::table('permissions')->whereIn('name', CustomerMessageAccess::PERMISSIONS)->count())
        ->toBe(count(CustomerMessageAccess::PERMISSIONS));
});
