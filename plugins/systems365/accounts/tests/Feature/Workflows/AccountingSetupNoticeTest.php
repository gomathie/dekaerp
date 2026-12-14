<?php

use Spatie\Permission\PermissionRegistrar as SpatiePermissionRegistrar;
use Systems365\Account\CompanyCurrencyContributions;
use Systems365\Account\Services\AccountingSetupService;
use Systems365\Security\Models\Permission;
use Systems365\Security\Models\Role;
use Systems365\Security\Models\User;
use Systems365\Security\PermissionRegistrar as SecurityPermissionRegistrar;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;

require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/*
 * U127 (owner, 2026-12-14): a company with no chart of accounts or journals
 * could not invoice, and its page said nothing. The company page now shows
 * "Accounting is not set up" with a button that runs AccountingSetupService.
 * Only installation staff for that company may press it.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');
});

it('lets a Super Admin set up a company left without accounting, and refuses its own users', function () {
    config(['app.accounting_auto_setup' => false]);
    $bare = Company::factory()->create();
    config(['app.accounting_auto_setup' => true]);

    expect(app(AccountingSetupService::class)->isSetUp($bare))->toBeFalse();

    // Created before anyone signs in: Role refuses a system role created by
    // a user who is not a Super Admin, which the member below is.
    $superAdminRole = Role::findOrCreate('super_admin', 'web');
    // Production's Super Admin role holds bypass_company_scope (security
    // migration 2026_11_10_000002); a fresh role here does not, and without it
    // the staff member sees only their own companies.
    $superAdminRole->givePermissionTo(Permission::findOrCreate('bypass_company_scope', 'web'));
    app(SpatiePermissionRegistrar::class)->forgetCachedPermissions();
    app(SecurityPermissionRegistrar::class)->forgetCachedPermissions();

    $member = CompanyHelper::actingAsCompanyUser($bare, []);

    expect(CompanyCurrencyContributions::maySetUpAccounting($bare))->toBeFalse();

    $staff = User::factory()->create(['is_active' => true]);
    $staff->assignRole($superAdminRole);
    // The member helper made Sanctum the default guard with the member on it,
    // so signing in on web alone leaves auth()->user() as the member.
    $this->actingAs($staff, 'web');
    app()->forgetInstance(CompanyContext::class);

    expect(CompanyCurrencyContributions::maySetUpAccounting($bare))->toBeTrue()
        ->and($member)->not->toBeNull();
});
