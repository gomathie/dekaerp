<?php

use Illuminate\Support\Facades\Auth;
use Systems365\Account\CompanyCurrencyContributions;
use Systems365\Account\Services\AccountingSetupService;
use Systems365\Security\Models\Role;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;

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

    $member = CompanyHelper::actingAsCompanyUser($bare, []);

    expect(CompanyCurrencyContributions::maySetUpAccounting($bare))->toBeFalse();

    $staff = User::factory()->create(['is_active' => true]);
    $staff->assignRole(Role::findOrCreate('super_admin', 'web'));
    Auth::guard('web')->login($staff);

    expect(CompanyCurrencyContributions::maySetUpAccounting($bare))->toBeTrue()
        ->and($member)->not->toBeNull();
});
