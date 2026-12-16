<?php

namespace Systems365\Logistics\Listeners;

use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Events\VehicleCostRecorded;
use Systems365\Fleet\Models\FuelEntry;
use Systems365\Fleet\Models\ServiceEntry;
use Systems365\Logistics\Enums\ExpensePaidBy;
use Systems365\Logistics\Enums\ExpenseState;
use Systems365\Logistics\Models\Expense;
use Systems365\Logistics\Models\ExpenseCategory;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Support\LogisticsAccess;

/**
 * Books a Fleet fuel or service entry as a draft Logistics expense (WP-15,
 * O2), so the cost goes through the same approval and billing path as every
 * other expense (WP-8) instead of a second one.
 *
 * It lives on the Logistics side because Fleet must never name a Logistics
 * class (F0): Fleet only announces the cost. A company without Logistics
 * keeps the entry and gets no expense; Fleet is sold on its own.
 *
 * Runs inside Fleet's recording transaction, so a refusal here (no expense
 * category) rolls the entry back rather than leaving a cost that never
 * reaches the books.
 *
 * Reads are past the scopes and held to the entry's own company: a listener
 * runs under whoever acted, not under the record's company (project memory).
 */
class BookVehicleCostAsExpense
{
    public function handle(VehicleCostRecorded $event): void
    {
        $entry = $event->entry;
        $companyId = (int) $entry->company_id;

        if (! LogisticsAccess::enabledFor($companyId) || (float) $entry->amount <= 0) {
            return;
        }

        $isFuel = $entry instanceof FuelEntry;
        $tripId = $isFuel ? $this->tripOnTheRoad($entry) : null;

        $expense = Expense::create([
            'company_id'   => $companyId,
            'date'         => $isFuel ? $entry->filled_at->toDateString() : $entry->serviced_at->toDateString(),
            'amount'       => $entry->amount,
            'currency_id'  => $entry->currency_id,
            'category_id'  => $this->categoryId($companyId, $isFuel ? 'FUEL' : 'REPAIRS'),
            'vehicle_id'   => $entry->vehicle_id,
            'trip_id'      => $tripId,
            'payee_id'     => $entry instanceof ServiceEntry ? $entry->vendor_id : null,
            'paid_by'      => ExpensePaidBy::COMPANY,
            'state'        => ExpenseState::DRAFT,
            'receipt_path' => $entry->receipt_path,
            'description'  => $isFuel
                ? __('logistics::vehicle-costs.expense.fuel', [
                    'litres'  => number_format((float) $entry->litres, 2),
                    'station' => $entry->station ?: '-',
                ])
                : __('logistics::vehicle-costs.expense.service', ['description' => $entry->description]),
        ]);

        // Query update: expense_id and trip_id are not fillable on the
        // entry, so nobody can point a fuel entry at another expense from a
        // form. The guarded Expense save above already ran in this
        // transaction, so the read-only company rule has been asked.
        $entry::withoutGlobalScopes()->whereKey($entry->getKey())->update(array_filter([
            'expense_id' => $expense->getKey(),
            'trip_id'    => $tripId,
        ]));
    }

    /**
     * The vehicle's trip on the road when the tank was filled, in the
     * vehicle's company, so fuel lands on the trip it was bought for.
     */
    protected function tripOnTheRoad(FuelEntry $entry): ?int
    {
        /** @var CarbonInterface $at */
        $at = $entry->filled_at;

        $tripId = Trip::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('vehicle_id', $entry->vehicle_id)
            ->where('company_id', $entry->company_id)
            ->whereNotNull('actual_start_at')
            ->where('actual_start_at', '<=', $at)
            ->where(fn ($query) => $query->whereNull('actual_end_at')->orWhere('actual_end_at', '>=', $at))
            ->orderByDesc('actual_start_at')
            ->value('id');

        return $tripId ? (int) $tripId : null;
    }

    /**
     * The company's own active category with that code, else the shared one.
     * None at all is refused, never guessed: an uncategorised cost would
     * fall out of every report that splits by category.
     */
    protected function categoryId(int $companyId, string $code): int
    {
        $id = ExpenseCategory::withoutGlobalScopes()
            ->where('code', $code)
            ->where('is_active', true)
            ->where(fn ($query) => $query->where('company_id', $companyId)->orWhereNull('company_id'))
            ->orderByRaw('company_id IS NULL')
            ->value('id');

        if (! $id) {
            throw ValidationException::withMessages(['amount' => __('logistics::vehicle-costs.errors.no-category', ['code' => $code])]);
        }

        return (int) $id;
    }
}
