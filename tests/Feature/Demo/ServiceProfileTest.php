<?php

use App\Support\Demo\DemoPopulator;
use App\Support\Demo\Profiles\ServiceProfile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Systems365\Account\Models\BankStatement;
use Systems365\Account\Models\BankStatementLine;
use Systems365\Account\Models\Expense;
use Systems365\Account\Models\InvoiceFollowUp;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Models\Payment;
use Systems365\Account\Models\Tax;
use Systems365\Attendance\Models\Attendance;
use Systems365\Employee\Models\Employee;
use Systems365\Inventory\Models\Product;
use Systems365\Invoice\Models\RecurringInvoicePeriod;
use Systems365\Invoice\Models\RecurringInvoiceTemplate;
use Systems365\Partner\Models\Partner;
use Systems365\Procedure\Models\Procedure;
use Systems365\Project\Models\Project;
use Systems365\Project\Models\ProjectStage;
use Systems365\Project\Models\Task;
use Systems365\Project\Models\TaskStage;
use Systems365\Project\Models\Timesheet;
use Systems365\Sale\Models\Order;
use Systems365\Security\Models\Permission;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Country;
use Systems365\Support\Models\Currency;
use Systems365\Support\Models\Letter;
use Systems365\TimeOff\Models\Leave;
use Systems365\TimeOff\Models\LeaveAllocation;

require_once __DIR__.'/Helpers.php';

beforeEach(function (): void {
    demoSetUp(['accounting']);
    Storage::fake('public');
});

/** @return array<string, int> */
function serviceDemoProjectCounts(int $companyId): array
{
    return [
        'contacts'        => Partner::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'projects'        => Project::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'project_stages'  => ProjectStage::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'tasks'           => Task::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'task_stages'     => TaskStage::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'timesheets'      => Timesheet::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'employees'       => Employee::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'attendance'      => Attendance::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'expenses'        => Expense::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'moves'           => Move::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'move_lines'      => MoveLine::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'taxes'           => Tax::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'templates'       => RecurringInvoiceTemplate::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'periods'         => RecurringInvoicePeriod::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'letters'         => Letter::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'leaves'          => Leave::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'allocations'     => LeaveAllocation::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'orders'          => Order::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'payments'        => Payment::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'procedures'      => Procedure::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'statements'      => BankStatement::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'statement_lines' => BankStatementLine::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'followups'       => InvoiceFollowUp::withoutGlobalScopes()->where('company_id', $companyId)->count(),
    ];
}

it('populates the service profile once and leaves another company untouched', function (): void {
    $currency = Currency::query()->where('name', 'KES')->first() ?? Currency::factory()->create(['name' => 'KES']);
    $country = Country::query()->where('code', 'KE')->first() ?? Country::factory()->create(['code' => 'KE', 'name' => 'Kenya']);
    $other = CompanyHelper::company();
    $company = CompanyHelper::company(['name' => 'MERU ADVISORY LTD', 'account_type' => 'commercial', 'country_id' => $country->id, 'currency_id' => $currency->id]);
    $otherBefore = serviceDemoProjectCounts($other->id);
    $profile = new ServiceProfile;
    $sections = ['user', 'accounting', 'taxes', 'contacts', 'products', 'purchases', 'hr', 'procedures', 'projects', 'projectbilling', 'bank', 'recurring', 'timeoff', 'letters', 'followups'];

    $report = app(DemoPopulator::class)->run($company, null, $sections, $profile);

    foreach ($sections as $section) {
        expect($report[$section]['status'])->toBe('done', $section.': '.$report[$section]['message']);
    }

    $first = serviceDemoProjectCounts($company->id);
    $names = array_column([...$profile->customers(), ...$profile->suppliers()], 0);
    expect(Partner::withoutGlobalScopes()->where('company_id', $company->id)->whereIn('name', $names)->count())->toBe(6)
        ->and($first['projects'])->toBe(4)
        ->and($first['tasks'])->toBe(8)
        ->and($first['timesheets'])->toBe(8)
        ->and($first['employees'])->toBe(10)
        ->and($first['attendance'])->toBeGreaterThan(0)
        ->and($first['expenses'])->toBe(4)
        ->and($first['templates'])->toBe(2)
        ->and($first['periods'])->toBe(4)
        ->and($first['letters'])->toBe(4)
        ->and($first['followups'])->toBe(2)
        ->and($first['leaves'])->toBe(5)
        ->and($first['procedures'])->toBe(2)
        ->and($first['statements'])->toBe(1)
        ->and(Tax::withoutGlobalScopes()->where('company_id', $company->id)->where('name', 'DEMO Kenya VAT 16%')->where('amount', 16)->count())->toBe(1)
        ->and(Journal::withoutGlobalScopes()->where('company_id', $company->id)->where('name', 'M-Pesa')->where('code', 'MPESA')->count())->toBe(1)
        ->and(Product::withoutGlobalScopes()->where('company_id', $company->id)->where('name', 'Advisory consulting hour')->firstOrFail()->uom->name)->toBe('Hours')
        ->and(Expense::withoutGlobalScopes()->where('company_id', $company->id)->whereNotNull('receipt_path')->count())->toBe(4)
        ->and(Storage::disk('public')->allFiles('accounts/expenses'))->toHaveCount(4);

    $orders = Order::withoutGlobalScopes()->where('company_id', $company->id)->where('client_order_ref', 'like', 'DEMO-HOURS-%')->get();
    expect($orders)->toHaveCount(4);
    $overdue = 0;
    foreach ($orders as $order) {
        $invoice = $order->accountMoves()->withoutGlobalScopes()->where('company_id', $company->id)->firstOrFail();
        expect($invoice->state->value)->toBe('posted')
            ->and(round((float) $invoice->amount_tax, 2))->toBe(round((float) $invoice->amount_untaxed * 0.16, 2));
        if ($invoice->invoice_date_due->lt(today()) && (float) $invoice->amount_residual > 0) {
            $overdue++;
        }
    }
    expect($overdue)->toBe(2);
    $mpesa = Journal::withoutGlobalScopes()->where('company_id', $company->id)->where('code', 'MPESA')->firstOrFail();
    expect(Payment::withoutGlobalScopes()->where('company_id', $company->id)->where('journal_id', $mpesa->id)->count())->toBe(1);

    foreach (Timesheet::withoutGlobalScopes()->where('company_id', $company->id)->get() as $timesheet) {
        expect(MoveLine::withoutGlobalScopes()->where('company_id', $company->id)->where('name', 'like', '%(timesheet #'.$timesheet->id.')')
            ->whereIn('move_id', Move::withoutGlobalScopes()->where('company_id', $company->id)->where('state', 'posted')->select('id'))->count())->toBe(1);
    }

    $user = User::query()->where('email', 'demo-service@demo-test.example.com')->firstOrFail();
    expect($user->allowedCompanies()->pluck('companies.id')->all())->toBe([$company->id])
        ->and($user->roles()->exists())->toBeFalse()
        ->and($user->permissions()->exists())->toBeFalse()
        ->and($user->isCompanyAdmin($company->id))->toBeTrue();

    $this->artisan('demo:populate', ['--company' => $company->id, '--profile' => 'service', '--only' => implode(',', $sections)])->assertExitCode(0);

    expect(serviceDemoProjectCounts($company->id))->toBe($first)
        ->and(serviceDemoProjectCounts($other->id))->toBe($otherBefore)
        ->and(Storage::disk('public')->allFiles('accounts/expenses'))->toHaveCount(4);
    Mail::assertNothingOutgoing();

    $tax = Tax::withoutGlobalScopes()->where('company_id', $company->id)->where('name', 'DEMO Kenya VAT 16%')->firstOrFail();
    $tax->forceFill(['tax_exigibility' => 'on_payment'])->save();
    $conflict = app(DemoPopulator::class)->run($company, null, ['taxes'], $profile);
    expect($conflict['taxes']['status'])->toBe('failed')
        ->and($conflict['taxes']['message'])->toContain('The demo tax name is already in use by a different tax.');

    $user->allowedCompanies()->attach($other->id);
    $refused = app(DemoPopulator::class)->run($company, null, ['contacts'], $profile);
    expect($refused['contacts'])->toBe([
        'status'  => 'failed',
        'message' => 'The demo login must be an active Company Admin of this company only, with no platform roles or direct permissions.',
    ])->and(serviceDemoProjectCounts($company->id))->toBe($first)
        ->and(serviceDemoProjectCounts($other->id))->toBe($otherBefore);
});

it('refuses a service demo when the company name, country or currency is wrong before writing', function (): void {
    $currency = Currency::query()->where('name', 'KES')->first() ?? Currency::factory()->create(['name' => 'KES']);
    $country = Country::query()->where('code', 'KE')->first() ?? Country::factory()->create(['code' => 'KE', 'name' => 'Kenya']);
    $otherCurrency = Currency::query()->where('name', 'ZZZ')->first() ?? Currency::factory()->create(['name' => 'ZZZ']);
    $company = CompanyHelper::company(['name' => 'MERU ADVISORY LTD', 'account_type' => 'commercial', 'country_id' => null, 'currency_id' => $currency->id]);
    $before = serviceDemoProjectCounts($company->id);

    $report = app(DemoPopulator::class)->run($company, null, ['user', 'contacts'], new ServiceProfile);

    expect($report['all'])->toBe([
        'status'  => 'failed',
        'message' => 'This demo profile requires its named commercial company with the configured country and currency; nothing was written.',
    ])->and(serviceDemoProjectCounts($company->id))->toBe($before)
        ->and(User::query()->where('email', 'demo-service@demo-test.example.com')->exists())->toBeFalse();

    foreach ([
        ['name' => 'OTHER COMPANY', 'country_id' => $country->id, 'currency_id' => $currency->id],
        ['name' => 'MERU ADVISORY LTD', 'country_id' => $country->id, 'currency_id' => $otherCurrency->id],
    ] as $attributes) {
        $other = CompanyHelper::company([...$attributes, 'account_type' => 'commercial']);
        $before = serviceDemoProjectCounts($other->id);
        $report = app(DemoPopulator::class)->run($other, null, ['user', 'contacts'], new ServiceProfile);

        expect($report['all']['status'])->toBe('failed')
            ->and(serviceDemoProjectCounts($other->id))->toBe($before);
    }
});

it('refuses a test account before populating a public service demo', function (): void {
    $currency = Currency::query()->where('name', 'KES')->first() ?? Currency::factory()->create(['name' => 'KES']);
    $country = Country::query()->where('code', 'KE')->first() ?? Country::factory()->create(['code' => 'KE', 'name' => 'Kenya']);
    $company = CompanyHelper::company(['name' => 'MERU ADVISORY LTD', 'account_type' => 'test', 'test_ends_at' => now()->addMonth(), 'country_id' => $country->id, 'currency_id' => $currency->id]);
    $before = serviceDemoProjectCounts($company->id);

    $report = app(DemoPopulator::class)->run($company, null, ['user', 'contacts'], new ServiceProfile);

    expect($report['all'])->toBe([
        'status'  => 'failed',
        'message' => 'This demo profile requires its named commercial company with the configured country and currency; nothing was written.',
    ])->and(serviceDemoProjectCounts($company->id))->toBe($before);
});

it('refuses an existing demo login with direct permissions before populating', function (): void {
    $currency = Currency::query()->where('name', 'KES')->first() ?? Currency::factory()->create(['name' => 'KES']);
    $country = Country::query()->where('code', 'KE')->first() ?? Country::factory()->create(['code' => 'KE', 'name' => 'Kenya']);
    $company = CompanyHelper::company(['name' => 'MERU ADVISORY LTD', 'account_type' => 'commercial', 'country_id' => $country->id, 'currency_id' => $currency->id]);
    $profile = new ServiceProfile;
    $created = app(DemoPopulator::class)->run($company, null, ['user'], $profile);
    expect($created['user']['status'])->toBe('done');

    $user = User::query()->where('email', 'demo-service@demo-test.example.com')->firstOrFail();
    $user->givePermissionTo(Permission::query()->where('guard_name', 'web')->firstOrFail());
    $before = serviceDemoProjectCounts($company->id);
    $report = app(DemoPopulator::class)->run($company, null, ['contacts'], $profile);

    expect($report['contacts'])->toBe([
        'status'  => 'failed',
        'message' => 'The demo login must be an active Company Admin of this company only, with no platform roles or direct permissions.',
    ])->and(serviceDemoProjectCounts($company->id))->toBe($before);
});

it('rolls back expenses and removes generated receipts when an expense is invalid', function (): void {
    $currency = Currency::query()->where('name', 'KES')->first() ?? Currency::factory()->create(['name' => 'KES']);
    $country = Country::query()->where('code', 'KE')->first() ?? Country::factory()->create(['code' => 'KE', 'name' => 'Kenya']);
    $company = CompanyHelper::company(['name' => 'MERU ADVISORY LTD', 'account_type' => 'commercial', 'country_id' => $country->id, 'currency_id' => $currency->id]);
    $profile = new class extends ServiceProfile
    {
        public function expenses(): array
        {
            return [['Sample expense', 100], ['Invalid expense', -1]];
        }
    };

    $report = app(DemoPopulator::class)->run($company, null, ['user', 'accounting', 'purchases'], $profile);

    expect($report['user']['status'])->toBe('done')
        ->and($report['accounting']['status'])->toBe('done')
        ->and($report['purchases']['status'])->toBe('failed')
        ->and($report['purchases']['message'])->toContain('Enter an amount greater than zero.')
        ->and(Expense::withoutGlobalScopes()->where('company_id', $company->id)->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles('accounts/expenses'))->toBe([]);
});
