<?php

namespace Systems365\Logistics\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Models\Document;
use Systems365\Logistics\Enums\ExpensePaidBy;
use Systems365\Logistics\Enums\ExpenseState;
use Systems365\Logistics\Models\Expense;
use Systems365\Logistics\Models\ExpenseCategory;
use Systems365\Logistics\Support\LogisticsAccess;

/**
 * Posts each due period of a fleet contract (a lease, a tracker
 * subscription, insurance paid monthly) as a draft expense (Logistics plan
 * §6b O1), so it is approved and billed through the WP-8 path like every
 * other cost.
 *
 * Exactly once per contract and period: the unique key
 * (document_id, contract_period_start) on logistics_expenses is the
 * guarantee, and a conflict is read as "already posted", never as an error.
 * Do not replace it with a check-then-insert: the daily run and a retry can
 * overlap.
 *
 * The contract's next date moves only in the same transaction as the
 * expense, so a failed period is tried again on the next run instead of
 * being skipped. The run has no user: a company the read-only billing rule
 * refuses is skipped and logged by id, never forced (project memory).
 */
class ContractPoster
{
    /**
     * At most this many periods per contract per run, so a contract entered
     * with a start date years ago cannot flood one run.
     */
    public const MAX_PERIODS_PER_RUN = 24;

    /**
     * @return int the number of expenses created
     */
    public function postDue(?CarbonImmutable $today = null): int
    {
        $today = ($today ?? CarbonImmutable::today())->startOfDay();
        $posted = 0;

        $documents = Document::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->whereNotNull('recurring_amount')
            ->whereNotNull('period')
            ->whereNotNull('vehicle_id')
            ->whereDate('next_post_at', '<=', $today)
            ->orderBy('id')
            ->get();

        foreach ($documents as $document) {
            if (! LogisticsAccess::enabledFor((int) $document->company_id)) {
                continue;
            }

            for ($i = 0; $i < self::MAX_PERIODS_PER_RUN; $i++) {
                $result = $this->postNext($document, $today);

                if ($result === null) {
                    break;
                }

                $posted += $result;
            }
        }

        return $posted;
    }

    /**
     * Posts the document's next period if it is due.
     *
     * @return int|null 1 when an expense was created, 0 when the period was
     *                  already posted, null when nothing more is due
     */
    protected function postNext(Document $document, CarbonImmutable $today): ?int
    {
        try {
            return DB::transaction(function () use ($document, $today): ?int {
                // Re-read under a lock: two overlapping runs must not both
                // move the same contract's date.
                $fresh = Document::withoutGlobalScopes()
                    ->whereKey($document->getKey())
                    ->whereNull('deleted_at')
                    ->lockForUpdate()
                    ->first();

                if (! $fresh || ! $fresh->next_post_at || $fresh->recurring_amount === null || ! $fresh->period) {
                    return null;
                }

                $start = CarbonImmutable::instance($fresh->next_post_at)->startOfDay();

                // Not yet due, or the contract has ended before this period.
                if ($start->greaterThan($today) || ($fresh->expires_at && $start->greaterThan($fresh->expires_at))) {
                    return null;
                }

                $created = $this->createExpense($fresh, $start);

                // Query update: next_post_at is not fillable and the
                // document's own save hooks (contract permission) are for
                // people, not for this run.
                Document::withoutGlobalScopes()->whereKey($fresh->getKey())
                    ->update(['next_post_at' => $fresh->period->next($start)->toDateString()]);

                $document->next_post_at = $fresh->period->next($start);

                return $created;
            });
        } catch (ValidationException $exception) {
            // A read-only company (trial ended, invoice overdue) refuses a
            // write with no user. Skip it and try again on a later run.
            Log::warning('logistics.contract-poster.skipped', [
                'document_id' => $document->getKey(),
                'company_id'  => $document->company_id,
            ]);

            return null;
        }
    }

    protected function createExpense(Document $document, CarbonImmutable $start): int
    {
        try {
            // A savepoint, so a unique conflict does not abort the outer
            // transaction on PostgreSQL and the date can still move.
            // forceFill: document_id and contract_period_start are not
            // fillable, so no form or API call can claim a contract period
            // and stop the real one from being posted.
            DB::transaction(fn () => (new Expense)->forceFill([
                'company_id'            => $document->company_id,
                'date'                  => $start->toDateString(),
                'amount'                => $document->recurring_amount,
                'currency_id'           => $document->currency_id,
                'category_id'           => $this->categoryId((int) $document->company_id),
                'vehicle_id'            => $document->vehicle_id,
                'paid_by'               => ExpensePaidBy::COMPANY,
                'state'                 => ExpenseState::DRAFT,
                'document_id'           => $document->getKey(),
                'contract_period_start' => $start->toDateString(),
                'description'           => __('logistics::vehicle-costs.expense.contract', [
                    'type'   => $document->type?->getLabel() ?? '',
                    'number' => $document->number ?: '-',
                    'period' => $start->toFormattedDateString(),
                ]),
            ])->save());

            return 1;
        } catch (UniqueConstraintViolationException) {
            return 0;
        }
    }

    /**
     * Contracts are booked under "Other", the company's own active one
     * first. None is refused rather than guessed.
     */
    protected function categoryId(int $companyId): int
    {
        $id = ExpenseCategory::withoutGlobalScopes()
            ->where('code', 'OTHER')
            ->where('is_active', true)
            ->where(fn ($query) => $query->where('company_id', $companyId)->orWhereNull('company_id'))
            ->orderByRaw('company_id IS NULL')
            ->value('id');

        if (! $id) {
            throw ValidationException::withMessages(['category_id' => __('logistics::vehicle-costs.errors.no-category', ['code' => 'OTHER'])]);
        }

        return (int) $id;
    }
}
