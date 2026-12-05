<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Systems365\Attendance\Filament\Clusters\Reporting\Pages\Absence;
use Systems365\Attendance\Filament\Clusters\Reporting\Pages\Lateness;
use Systems365\Attendance\Filament\Clusters\Reporting\Pages\Overtime;
use Systems365\Attendance\Filament\Resources\AttendanceResource;
use Systems365\Attendance\Models\Attendance;

require_once __DIR__.'/../../Helpers/AttendanceHelper.php';

beforeEach(function (): void {
    AttendanceHelper::install();
});

it('generates the page permission each attendance report asks for', function (): void {
    // Every other report test grants the permission by hand, so they would all
    // still pass if Shield generated a different name than the page checks for.
    // In production that is a report nobody can open, however many boxes their
    // role has ticked.
    FilamentHelper::bootAdminPanel();

    $generated = collect(FilamentShield::getPages())
        ->flatMap(fn (array $page): array => array_keys($page['permissions']))
        ->all();

    expect($generated)
        ->toContain('page_attendance_lateness')
        ->toContain('page_attendance_overtime')
        ->toContain('page_attendance_absence')
        // A cluster is excluded on purpose: it guards itself with the company switch.
        ->not->toContain('page_attendance_reporting');
});

it('hides a report from a user without its page permission', function (): void {
    $company = AttendanceHelper::enable(AttendanceHelper::company());

    CompanyHelper::actingAsCompanyUser($company);

    expect(Lateness::canAccess())->toBeFalse();

    CompanyHelper::actingAsCompanyUser($company, ['page_attendance_lateness']);

    expect(Lateness::canAccess())->toBeTrue()
        ->and(Overtime::canAccess())->toBeFalse();
});

it('hides every report from a company that has not enabled attendance', function (): void {
    $company = AttendanceHelper::company();

    CompanyHelper::actingAsCompanyUser($company, [
        'page_attendance_lateness',
        'page_attendance_overtime',
        'page_attendance_absence',
    ]);

    expect(Lateness::canAccess())->toBeFalse()
        ->and(Overtime::canAccess())->toBeFalse()
        ->and(Absence::canAccess())->toBeFalse();
});

it('lists only the viewer own rows without the view-any permission', function (): void {
    $company = AttendanceHelper::company();

    $user = CompanyHelper::actingAsCompanyUser($company);
    $mine = AttendanceHelper::employee($company, ['user_id' => $user->id]);
    $colleague = AttendanceHelper::employee($company);

    $own = Attendance::factory()->create([
        'company_id'  => $company->id,
        'employee_id' => $mine->id,
    ]);

    $other = Attendance::factory()->create([
        'company_id'  => $company->id,
        'employee_id' => $colleague->id,
    ]);

    $ids = AttendanceResource::getEloquentQuery()->pluck('id')->all();

    expect($ids)->toContain($own->id)
        ->and($ids)->not->toContain($other->id);
});

it('lists every attendance in the company to a view-any user', function (): void {
    $company = AttendanceHelper::company();

    CompanyHelper::actingAsCompanyUser($company, ['view_any_attendance_attendance']);

    // The factory gives every employee the first user, and `user_id` is unique
    // on employees; two employees in one test must be given none.
    $first = Attendance::factory()->create([
        'company_id'  => $company->id,
        'employee_id' => AttendanceHelper::employee($company, ['user_id' => null])->id,
    ]);

    $second = Attendance::factory()->create([
        'company_id'  => $company->id,
        'employee_id' => AttendanceHelper::employee($company, ['user_id' => null])->id,
    ]);

    $ids = AttendanceResource::getEloquentQuery()->pluck('id')->all();

    expect($ids)->toContain($first->id)->toContain($second->id);
});

/**
 * Sentry DEKAERP-24 (2026-11-23): every report crashed with a TypeError for a
 * view-any user, because "everyone" came back as null and the reports take a
 * list. "Everyone" is now the employees of the viewer's company scope, so the
 * reports open, and another company's staff are still never in them.
 */
it('opens every report for a view-any user without reaching another company', function (): void {
    $company = AttendanceHelper::enable(AttendanceHelper::company());
    $other = CompanyHelper::asNobody(fn () => AttendanceHelper::enable(AttendanceHelper::company()));

    CompanyHelper::actingAsCompanyUser($company, [
        'view_any_attendance_attendance',
        'page_attendance_lateness',
        'page_attendance_overtime',
        'page_attendance_absence',
    ]);

    $colleague = AttendanceHelper::employee($company, ['user_id' => null]);
    $outsider = CompanyHelper::asNobody(fn () => AttendanceHelper::employee($other, ['user_id' => null]));

    $ids = (fn (): array => $this->visibleEmployeeIds())->call(new Lateness);

    expect($ids)->toContain($colleague->id)
        ->not->toContain($outsider->id);

    foreach ([Lateness::class, Overtime::class, Absence::class] as $report) {
        expect((fn (): array => $this->rows())->call(new $report))->toBeArray();
    }
});
