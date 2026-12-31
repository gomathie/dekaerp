<?php

use App\Support\Demo\DemoPopulator;
use Systems365\Account\Models\BankStatement;
use Systems365\Account\Models\BankStatementLine;
use Systems365\Account\Models\Move;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Invoice\Models\RecurringInvoicePeriod;
use Systems365\Invoice\Models\RecurringInvoiceTemplate;
use Systems365\Support\Models\Letter;
use Systems365\TimeOff\Models\Leave;
use Systems365\TimeOff\Models\LeaveAllocation;

require_once __DIR__.'/Helpers.php';

/**
 * The five demo sections added 2026-12-29 (bank reconciliation, recurring
 * invoices, vehicle bookings, time off, letters): each through its module's
 * own service, in the demo company only, and adding nothing on a second run.
 */
beforeEach(function (): void {
    demoSetUp(['accounting']);
});

/** The sections the five new ones build on, then the five. */
const DEMO_MORE_SECTIONS = ['user', 'accounting', 'contacts', 'products', 'sales', 'fleet', 'hr', 'bank', 'recurring', 'bookings', 'timeoff', 'letters'];

it('skips the water recurring section when its customer has not been created', function (): void {
    $company = demoCompany();
    $report = app(DemoPopulator::class)->run($company, null, ['user', 'accounting', 'recurring']);

    expect($report['recurring'])->toBe([
        'status'  => 'skipped',
        'message' => 'run the "accounting" and "contacts" sections first.',
    ]);
});

/** @return array<string, int> */
function demoMoreCounts(int $companyId): array
{
    return [
        'statements'  => BankStatement::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'lines'       => BankStatementLine::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'templates'   => RecurringInvoiceTemplate::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'periods'     => RecurringInvoicePeriod::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'bookings'    => VehicleBooking::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'leaves'      => Leave::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'allocations' => LeaveAllocation::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'letters'     => Letter::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'moves'       => Move::withoutGlobalScopes()->where('company_id', $companyId)->count(),
    ];
}

it('fills bank, recurring, bookings, time off and letters through the services, once', function (): void {
    $other = CompanyHelper::company();
    $company = demoCompany();
    $otherBefore = demoMoreCounts($other->id);

    $report = app(DemoPopulator::class)->run($company, null, DEMO_MORE_SECTIONS);

    foreach (['bank', 'recurring', 'bookings', 'timeoff', 'letters'] as $section) {
        expect($report[$section]['status'])->toBe('done', $section.': '.$report[$section]['message']);
    }

    $first = demoMoreCounts($company->id);

    $statement = BankStatement::withoutGlobalScopes()->where('company_id', $company->id)->where('name', 'DEMO bank statement')->firstOrFail();
    $lines = BankStatementLine::withoutGlobalScopes()->where('statement_id', $statement->id)->get();
    $template = RecurringInvoiceTemplate::withoutGlobalScopes()->where('company_id', $company->id)->where('name', 'Monthly Maintenance Contract')->firstOrFail();
    $bookings = VehicleBooking::withoutGlobalScopes()->where('company_id', $company->id)->where('reason', 'like', 'Demo trip:%')->get();
    $leaves = Leave::withoutGlobalScopes()->where('company_id', $company->id)->where('private_name', 'like', 'Demo leave:%')->get();

    expect($lines->where('is_reconciled', true)->count())->toBeGreaterThanOrEqual(1)
        ->and($lines->where('is_reconciled', false)->count())->toBe(3)
        ->and(round((float) $statement->balance_start + (float) $lines->sum('amount'), 2))->toBe(round((float) $statement->balance_end_real, 2))
        ->and(RecurringInvoicePeriod::withoutGlobalScopes()->where('recurring_template_id', $template->id)->whereNotNull('move_id')->count())->toBe(2)
        ->and($bookings)->toHaveCount(5)
        ->and($bookings->pluck('state')->map(fn ($state) => $state->value)->sort()->values()->all())->toBe(['approved', 'in_use', 'requested', 'returned', 'returned'])
        ->and($bookings->where('damage_reported', true))->toHaveCount(1)
        ->and($leaves)->toHaveCount(5)
        ->and($leaves->pluck('state')->map(fn ($state) => $state instanceof BackedEnum ? $state->value : $state)->unique()->sort()->values()->all())->toBe(['confirm', 'refuse', 'validate_two'])
        ->and(LeaveAllocation::withoutGlobalScopes()->where('company_id', $company->id)->where('state', 'validate_two')->count())->toBe(10)
        ->and(Letter::withoutGlobalScopes()->where('company_id', $company->id)->where('is_template', false)->pluck('type')->map(fn ($type) => $type->value)->sort()->values()->all())->toBe(['agreement', 'letter']);

    $second = app(DemoPopulator::class)->run($company, null, DEMO_MORE_SECTIONS);

    expect(collect($second)->filter(fn (array $row): bool => $row['status'] === 'failed')->all())->toBe([])
        ->and(demoMoreCounts($company->id))->toBe($first)
        ->and(demoMoreCounts($other->id))->toBe($otherBefore);
});
