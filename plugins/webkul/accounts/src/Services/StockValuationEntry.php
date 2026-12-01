<?php

namespace Webkul\Account\Services;

use Carbon\CarbonInterface;
use Webkul\Account\Enums\DisplayType;
use Webkul\Account\Enums\MoveState;
use Webkul\Account\Enums\MoveType;
use Webkul\Account\Facades\Account as AccountFacade;
use Webkul\Account\Models\Move;
use Webkul\Support\Models\Company;

/**
 * The journal entry of one valued stock movement (I1, perpetual valuation,
 * docs/planned/04-inventory-plan.md §6): one account debited, one credited,
 * for the same amount in the company currency, posted on the movement's date
 * in the company's Inventory Valuation journal.
 *
 * One builder for every stock valuation entry (receipts, deliveries, returns,
 * counts, scrap, the opening balance), like ExpenseEntry for expenses, so the
 * postings cannot drift apart. Lines carry an explicit PRODUCT display type:
 * without it MoveLine::computeAccountId() replaces the account with the
 * journal's default and MoveCalculator zeroes the totals (AGENTS.md). Totals
 * and posting are DEKA's own, so the lock date and the balance check apply.
 *
 * The caller is the stock side, which has already decided the accounts and
 * the amount; this class only writes them. A negative amount swaps the sides.
 */
class StockValuationEntry
{
    public function post(
        int $companyId,
        int $journalId,
        CarbonInterface|string $date,
        int $debitAccountId,
        int $creditAccountId,
        float $amount,
        string $label,
        ?string $reference = null,
        ?int $creatorId = null,
    ): ?Move {
        $amount = round($amount, 2);

        if ($amount == 0.0) {
            return null;
        }

        if ($amount < 0) {
            [$debitAccountId, $creditAccountId] = [$creditAccountId, $debitAccountId];
            $amount = -$amount;
        }

        $currencyId = Company::query()->withoutGlobalScopes()->whereKey($companyId)->value('currency_id');

        $move = new Move([
            'move_type'   => MoveType::ENTRY,
            'state'       => MoveState::DRAFT,
            'company_id'  => $companyId,
            'journal_id'  => $journalId,
            'currency_id' => $currencyId,
            'date'        => $date,
            'reference'   => $reference,
            'creator_id'  => $creatorId,
        ]);

        $move->save();

        $this->line($move, $debitAccountId, $label, $amount, 0.0, $creatorId);
        $this->line($move, $creditAccountId, $label, 0.0, $amount, $creatorId);

        return AccountFacade::confirmMove(AccountFacade::computeAccountMove($move->refresh()));
    }

    protected function line(Move $move, int $accountId, string $label, float $debit, float $credit, ?int $creatorId): void
    {
        $move->lines()->create([
            'name'            => $label,
            'date'            => $move->date,
            'creator_id'      => $creatorId,
            'parent_state'    => $move->state,
            'display_type'    => DisplayType::PRODUCT,
            'account_id'      => $accountId,
            'company_id'      => $move->company_id,
            'currency_id'     => $move->currency_id,
            'debit'           => $debit,
            'credit'          => $credit,
            'balance'         => $debit - $credit,
            'amount_currency' => $debit - $credit,
        ]);
    }
}
