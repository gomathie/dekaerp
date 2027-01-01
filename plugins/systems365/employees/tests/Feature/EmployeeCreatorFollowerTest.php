<?php

use Systems365\Employee\Models\Employee;
use Systems365\Partner\Models\Partner;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/CompanyHelper.php';

beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('employees');
});

/**
 * UF-053f (upstream #1977): creator_id was filled only in the saved hook,
 * after chatter's created hook had looked for it, so whoever created an
 * employee was never a follower. creator_id is deliberately null here, as a
 * form that does not send it leaves it: the factory would fill it.
 */
it('adds the person who creates an employee as a follower', function (): void {
    $company = Company::factory()->create();
    $user = CompanyHelper::actingAsCompanyUser($company);

    if (! $user->partner_id) {
        $user->forceFill(['partner_id' => Partner::factory()->create(['company_id' => $company->id])->id])->save();
    }

    $employee = Employee::factory()->create([
        'company_id' => $company->id,
        'user_id'    => null,
        'creator_id' => null,
    ]);

    expect((int) $employee->refresh()->creator_id)->toBe((int) $user->id)
        ->and($employee->isFollowedBy(Partner::withoutGlobalScopes()->find($user->partner_id)))->toBeTrue();
});
