<?php

use Illuminate\Support\Facades\DB;
use Systems365\Employee\Enums\DistanceUnit;
use Systems365\Employee\Models\Employee;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';

beforeEach(function (): void {
    TestBootstrapHelper::ensureERPInstalled();
    TestBootstrapHelper::ensurePluginInstalled('employees');
});

/**
 * UF-003 (2026-12-01): the column defaulted to "km", a unit DistanceUnit,
 * the form and the API do not know. Stored "km" becomes "kilometer", the
 * default follows, and a unit that cannot be mapped safely ("miles") is kept.
 */
it('renames km to kilometer and leaves any other unit alone', function () {
    // No user: user_id is unique and the factory reuses one.
    $km = Employee::factory()->create(['user_id' => null]);
    $miles = Employee::factory()->create(['user_id' => null]);

    DB::table('employees_employees')->where('id', $km->getKey())->update(['distance_home_work_unit' => 'km']);
    DB::table('employees_employees')->where('id', $miles->getKey())->update(['distance_home_work_unit' => 'miles']);

    (require __DIR__.'/../../database/migrations/2026_12_01_000001_normalize_employee_distance_unit.php')->up();

    expect(DB::table('employees_employees')->where('id', $km->getKey())->value('distance_home_work_unit'))->toBe('kilometer')
        ->and(DB::table('employees_employees')->where('id', $miles->getKey())->value('distance_home_work_unit'))->toBe('miles');
});

it('gives a new employee a unit the form offers', function () {
    // Run here too: a test database installed before this migration existed
    // keeps the old default otherwise. The migration is safe to repeat.
    (require __DIR__.'/../../database/migrations/2026_12_01_000001_normalize_employee_distance_unit.php')->up();

    $employee = Employee::factory()->create();

    DB::table('employees_employees')->where('id', $employee->getKey())->update(['distance_home_work_unit' => DB::raw('DEFAULT')]);

    expect(DB::table('employees_employees')->where('id', $employee->getKey())->value('distance_home_work_unit'))
        ->toBe(DistanceUnit::KILOMETER->value)
        ->and(array_keys(DistanceUnit::options()))->toContain(Employee::factory()->make()->distance_home_work_unit);
});
