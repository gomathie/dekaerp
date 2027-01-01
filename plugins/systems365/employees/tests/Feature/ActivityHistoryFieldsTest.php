<?php

use Systems365\Chatter\Models\Message;
use Systems365\Employee\Models\Department;
use Systems365\Employee\Models\Employee;
use Systems365\Partner\Models\Partner;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/CompanyHelper.php';

beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('employees');
});

/**
 * UF-053e (upstream #1704): contacts, employees and departments used
 * HasLogActivity with no field list, so an edit left no history. Each now
 * records named fields under a readable label. Records are reloaded before
 * the edit: the trait skips updates on a model still marked wasRecentlyCreated.
 */
function uf053eUpdatedProperties($record): array
{
    return (array) Message::withoutGlobalScopes()
        ->where('messageable_type', $record->getMorphClass())
        ->where('messageable_id', $record->getKey())
        ->where('event', 'updated')
        ->latest('id')
        ->value('properties');
}

it('records a contact city change under its label', function (): void {
    $company = Company::factory()->create();
    CompanyHelper::actingAsCompanyUser($company);

    $partner = Partner::factory()->create(['company_id' => $company->id, 'city' => 'Accra']);
    $partner = $partner->fresh();
    $partner->update(['city' => 'Kumasi']);

    $properties = uf053eUpdatedProperties($partner);

    expect($properties)->toHaveKey(__('partners::models/partner.log-attributes.city'))
        ->and($properties[__('partners::models/partner.log-attributes.city')]['new_value'])->toBe('Kumasi');
});

it('records an employee school change and a department manager change', function (): void {
    $company = Company::factory()->create();
    CompanyHelper::actingAsCompanyUser($company);

    $employee = Employee::factory()->create(['company_id' => $company->id, 'user_id' => null, 'study_school' => 'KNUST']);
    $employee = $employee->fresh();
    $employee->update(['study_school' => 'University of Ghana']);

    $department = Department::factory()->create(['company_id' => $company->id, 'manager_id' => null]);
    $department = $department->fresh();
    $department->update(['manager_id' => $employee->id]);

    expect(uf053eUpdatedProperties($employee))->toHaveKey(__('employees::models/employee.log-attributes.study_school'))
        ->and(uf053eUpdatedProperties($department))->toHaveKey(__('employees::models/department.log-attributes.manager'));
});
