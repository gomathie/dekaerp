<?php

namespace Systems365\Account\Services;

use Carbon\CarbonInterface;
use InvalidArgumentException;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Move;
use Systems365\Support\Models\Company;

/**
 * The journal entry of one valued stock movement (I1, perpetual valuation,
 * docs/completed/inventory-plan.md §6): one account debited, one credited,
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

        return $this->postLines(
            companyId: $companyId,
            journalId: $journalId,
            date: $date,
            amounts: [[$debitAccountId, $amount], [$creditAccountId, -$amount]],
            label: $label,
            reference: $reference,
            creatorId: $creatorId,
        );
    }

    /**
     * One entry with several lines: each [account id, signed amount], a
     * positive amount debited, a negative one credited. A bill price
     * difference splits between stock still on hand and goods already sold,
     * against Stock Interim, in one entry. Lines that round to zero are left
     * out; the amounts must balance, or nothing is written.
     *
     * @param  array<int, array{0: int, 1: float}>  $amounts
     */
    public function postLines(
        int $companyId,
        int $journalId,
        CarbonInterface|string $date,
        array $amounts,
        string $label,
        ?string $reference = null,
        ?int $creatorId = null,
    ): ?Move {
        $amounts = array_values(array_filter(
            array_map(fn (array $line): array => [(int) $line[0], round((float) $line[1], 2)], $amounts),
            fn (array $line): bool => $line[1] != 0.0,
        ));

        if ($amounts === []) {
            return null;
        }

        // Unbalanced amounts would post an entry that does not balance:
        // refuse before writing rather than let the posting check fail half way.
        if (abs(array_sum(array_column($amounts, 1))) >= 0.005) {
            throw new InvalidArgumentException('A stock valuation entry must balance.');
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

        foreach ($amounts as [$accountId, $signed]) {
            $this->line($move, $accountId, $label, max($signed, 0.0), max(-$signed, 0.0), $creatorId);
        }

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
