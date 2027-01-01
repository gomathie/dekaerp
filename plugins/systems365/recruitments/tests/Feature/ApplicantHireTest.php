<?php

use Illuminate\Support\Facades\DB;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Recruitment\Enums\ApplicationStatus;
use Systems365\Recruitment\Models\Applicant;
use Systems365\Recruitment\Models\Candidate;
use Systems365\Recruitment\Models\Stage;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/FilamentHelper.php';

/**
 * UF-052c (upstream #1912): Create employee was offered on applicants still in
 * progress and left them Ongoing. It is offered only from the hired stage and
 * marks the applicant hired. The applicant is built with `create()`, because
 * the recruitment models have no HasFactory.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('recruitments');

    DB::table('plugins')->updateOrInsert(
        ['name' => 'recruitments'],
        ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
    );

    Package::$plugins = Plugin::all()->keyBy('name');
});

function uf052Applicant(bool $hiredStage): Applicant
{
    $partner = Partner::factory()->create();

    $candidate = Candidate::query()->create([
        'name'       => 'Ama Mensah',
        'email_from' => 'ama@example.com',
        'partner_id' => $partner->id,
        'company_id' => $partner->company_id,
    ]);

    $stage = Stage::query()->create([
        'name'           => $hiredStage ? 'Hired' : 'Interview',
        'sort'           => 1,
        'hired_stage'    => $hiredStage,
        'legend_blocked' => 'Blocked',
        'legend_done'    => 'Ready',
        'legend_normal'  => 'In progress',
    ]);

    return Applicant::query()->create([
        'candidate_id' => $candidate->id,
        'stage_id'     => $stage->id,
        'company_id'   => $candidate->company_id,
        'is_active'    => true,
    ]);
}

it('refuses to create an employee for an applicant outside the hired stage', function () {
    FilamentHelper::actingAs([]);

    $applicant = uf052Applicant(hiredStage: false);

    expect($applicant->isInHiredStage())->toBeFalse()
        ->and($applicant->createEmployee())->toBeNull()
        ->and($applicant->refresh()->date_closed)->toBeNull()
        ->and($applicant->candidate->refresh()->employee_id)->toBeNull();
});

it('marks the applicant hired when an employee is created from the hired stage', function () {
    FilamentHelper::actingAs([]);

    $applicant = uf052Applicant(hiredStage: true);

    expect($applicant->isInHiredStage())->toBeTrue();

    $employee = $applicant->createEmployee();

    expect($employee)->not->toBeNull()
        ->and($applicant->refresh()->date_closed)->not->toBeNull()
        ->and($applicant->application_status)->toBe(ApplicationStatus::HIRED)
        ->and($applicant->candidate->refresh()->employee_id)->toBe($employee->id);
});
