<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Systems365\Employee\Models\Employee;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Recruitment\Models\Applicant;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/FilamentHelper.php';

/**
 * UF-048e (upstream #1881): a recruiter who may only view applicants was
 * offered Create Employee, Refuse and the state switch, and Create Employee
 * made an employee record.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('recruitments');

    DB::table('plugins')->updateOrInsert(
        ['name' => 'recruitments'],
        ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
    );

    Package::$plugins = Plugin::all()->keyBy('name');
});

it('refuses the applicant actions to a view-only recruiter', function () {
    $user = FilamentHelper::actingAs(['view_any_recruitment_applicant', 'view_recruitment_applicant']);

    // The page actions authorize with exactly these two questions; the
    // recruitment factories cannot build an applicant (its models have no
    // HasFactory), so the rule is asked directly.
    expect(Gate::forUser($user)->allows('update', new Applicant))->toBeFalse()
        ->and(Gate::forUser($user)->allows('create', Employee::class))->toBeFalse();
});
