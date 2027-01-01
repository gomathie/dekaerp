<?php

namespace Systems365\Logistics\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use LogicException;
use Systems365\Logistics\Enums\ExpenseState;
use Systems365\Logistics\Exceptions\ExpenseNotAttributable;
use Systems365\Logistics\Exceptions\ReceiptRequired;
use Systems365\Logistics\Models\Expense;
use Systems365\Logistics\Models\ExpenseCategory;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\Security\Services\PushNotifications;

class ExpenseApproval
{
    public function submit(Expense $expense): Expense
    {
        $expense = $this->transition($expense, ExpenseState::SUBMITTED, 'update');

        // Phone alert (2026-12-31) to whoever may decide it in the app's
        // approval inbox, never the submitter. Queued after the commit; a
        // failure there never undoes the submission.
        app(PushNotifications::class)->toApprovers(
            (int) $expense->company_id,
            'expense',
            (int) $expense->getKey(),
            'logistics::push.expense-waiting.title',
            'logistics::push.expense-waiting.body',
            exceptUserId: Auth::id(),
        );

        return $expense;
    }

    public function approve(Expense $expense): Expense
    {
        return $this->transition($expense, ExpenseState::APPROVED, 'approve');
    }

    public function reject(Expense $expense): Expense
    {
        return $this->transition($expense, ExpenseState::REJECTED, 'approve');
    }

    protected function transition(Expense $expense, ExpenseState $to, string $ability): Expense
    {
        return DB::transaction(function () use ($expense, $to, $ability): Expense {
            $expense = Expense::query()
                ->whereKey($expense->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            LogisticsAccess::ensureEnabled((int) $expense->company_id);
            Gate::authorize($ability, $expense);

            $from = $expense->state;

            if (! $from->canTransitionTo($to)) {
                throw new LogicException("Expense cannot transition from {$from->value} to {$to->value}.");
            }

            $this->ensureAttributable($expense, $to);

            $this->ensureReceiptAttached($expense, $to);

            $expense->state = $to;

            if ($to === ExpenseState::APPROVED) {
                $expense->approved_by_id = Auth::id();
                $expense->approved_at = now();
            }

            if ($to === ExpenseState::REJECTED) {
                $expense->approved_by_id = null;
                $expense->approved_at = null;
            }

            $expense->save();

            return $expense->refresh();
        });
    }

    /**
     * Every cost must hang off a shipment, a trip or a vehicle.
     *
     * The expense form already requires one of the three, but the form is not
     * the boundary. An unattributable cost cannot be put on a shipment's margin
     * and cannot be billed on (WP-8b), so it is stopped at the same two points
     * as the receipt rule rather than discovered later by whoever tries to post
     * the bill.
     */
    protected function ensureAttributable(Expense $expense, ExpenseState $to): void
    {
        if (! in_array($to, [ExpenseState::SUBMITTED, ExpenseState::APPROVED], true)) {
            return;
        }

        if ($expense->shipment_id || $expense->trip_id || $expense->vehicle_id) {
            return;
        }

        throw ExpenseNotAttributable::make();
    }

    /**
     * Enforce the category's `requires_receipt` rule where money is at stake.
     *
     * The expense form already marks the upload required, but that only binds
     * someone using the form. The API, a console command, an import or a direct
     * call to this service would otherwise walk an unevidenced expense straight
     * through to approved, which is the point at which the company agrees to
     * pay it. Checked on submission (the claimant asserting the claim is
     * complete) and again on approval, because an expense can reach `submitted`
     * without passing through submit() - a seeded record, an import, an API
     * write.
     */
    protected function ensureReceiptAttached(Expense $expense, ExpenseState $to): void
    {
        if (! in_array($to, [ExpenseState::SUBMITTED, ExpenseState::APPROVED], true)) {
            return;
        }

        if (filled($expense->receipt_path)) {
            return;
        }

        // Read scope-free by key: this can run from a queued job or a console
        // command, where the active company is not the expense's, and a
        // category hidden by the company scope would read as "no receipt
        // needed" - the rule failing open, which is the wrong way round.
        $category = ExpenseCategory::withoutGlobalScopes()
            ->whereKey($expense->category_id)
            ->first();

        if (! $category?->requires_receipt) {
            return;
        }

        throw ReceiptRequired::forCategory((string) $category->name);
    }
}
