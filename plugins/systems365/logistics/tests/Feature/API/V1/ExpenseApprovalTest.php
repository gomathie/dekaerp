<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Systems365\Logistics\Enums\ExpenseState;
use Systems365\Logistics\Models\Expense;
use Systems365\Logistics\Models\ExpenseCategory;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../Helpers/LogisticsHelper.php';

/**
 * Submitted Logistics expenses in the app's approvals (2026-12-19), decided
 * only by ExpenseApproval.
 */
beforeEach(function (): void {
    LogisticsHelper::install();
    $this->company = LogisticsHelper::enable(LogisticsHelper::company());
});

function submittedExpense(Company $company, array $overrides = []): Expense
{
    return CompanyHelper::asNobody(fn () => Expense::factory()->create([
        'company_id'  => $company->id,
        'category_id' => ExpenseCategory::factory()->create(['requires_receipt' => false])->id,
        'shipment_id' => LogisticsHelper::shipment($company)->id,
        'amount'      => 120,
        'state'       => ExpenseState::SUBMITTED,
        ...$overrides,
    ]));
}

function decideExpense(Expense $expense, array $body, array $permissions = ['approve_logistics_expense']): TestResponse
{
    $user = CompanyHelper::actingAsCompanyUser(test()->company, $permissions);
    $token = $user->createToken('app', ['read', 'write'])->plainTextToken;
    auth()->guard('web')->forgetUser();
    auth()->forgetGuards();

    return test()->withToken($token)
        ->withHeaders(['X-Company-Id' => (string) test()->company->id])
        ->postJson(route('admin.api.v1.approvals.decide', ['type' => 'expense', 'id' => $expense->id]), $body);
}

it('approves a submitted expense under the person\'s own name', function (): void {
    $expense = submittedExpense($this->company);

    decideExpense($expense, ['decision' => 'approve'])
        ->assertOk()
        ->assertJsonPath('data.state', 'approved')
        ->assertJsonPath('data.amount', '120.00');

    expect($expense->refresh()->state)->toBe(ExpenseState::APPROVED)
        ->and($expense->approved_by_id)->not->toBeNull();
});

it('refuses an expense and keeps the reason in its history', function (): void {
    $expense = submittedExpense($this->company);

    decideExpense($expense, ['decision' => 'refuse', 'reason' => 'Wrong trip'])->assertOk()->assertJsonPath('data.state', 'refused');

    expect(DB::table('chatter_messages')->where('messageable_id', $expense->id)->where('type', 'comment')->latest('id')->value('body'))
        ->toContain('Wrong trip');
});

it('says why an expense without its receipt cannot be approved', function (): void {
    $category = CompanyHelper::asNobody(fn () => ExpenseCategory::factory()->create(['requires_receipt' => true]));
    $expense = submittedExpense($this->company, ['category_id' => $category->id, 'receipt_path' => null]);

    decideExpense($expense, ['decision' => 'approve'])
        ->assertStatus(422)
        ->assertJsonPath('errors.decision.0', __('logistics::exceptions.receipt-required', ['category' => $category->name]));

    expect($expense->refresh()->state)->toBe(ExpenseState::SUBMITTED);
});

it('refuses a person without the approve permission, and another company\'s expense', function (): void {
    $expense = submittedExpense($this->company);
    decideExpense($expense, ['decision' => 'approve'], ['view_logistics_expense'])->assertForbidden();

    $foreign = submittedExpense(LogisticsHelper::enable(LogisticsHelper::company()));
    decideExpense($foreign, ['decision' => 'approve'])->assertNotFound();
});
