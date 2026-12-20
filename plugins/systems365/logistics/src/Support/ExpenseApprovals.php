<?php

namespace Systems365\Logistics\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Systems365\Logistics\Enums\ExpenseState;
use Systems365\Logistics\Exceptions\ExpenseNotAttributable;
use Systems365\Logistics\Exceptions\ReceiptRequired;
use Systems365\Logistics\Models\Expense;
use Systems365\Logistics\Services\ExpenseApproval;
use Systems365\Security\Models\User;
use Systems365\Support\Contracts\ApprovalType;

/**
 * Submitted Logistics expenses in the app's approvals, decided only by
 * ExpenseApproval. Expenses of the Invoices module post at once and have no
 * approval, so they never appear here.
 */
class ExpenseApprovals implements ApprovalType
{
    public function __construct(protected ExpenseApproval $approval) {}

    public function waiting(User $user, int $companyId): array
    {
        return $this->query($companyId)
            ->where('state', ExpenseState::SUBMITTED)
            ->orderBy('created_at')
            ->limit(100)
            ->get()
            ->filter(fn (Expense $expense): bool => $user->can('approve', $expense))
            ->map(fn (Expense $expense): array => $this->present($expense))
            ->values()
            ->all();
    }

    public function item(User $user, int $companyId, int $id): ?array
    {
        $expense = $this->query($companyId)->find($id);

        return $expense && $user->can('approve', $expense) ? $this->present($expense) : null;
    }

    public function approve(User $user, int $companyId, int $id): void
    {
        try {
            $this->approval->approve($this->submitted($companyId, $id));
        } catch (ReceiptRequired|ExpenseNotAttributable $exception) {
            throw ValidationException::withMessages(['decision' => $exception->getMessage()]);
        }
    }

    public function refuse(User $user, int $companyId, int $id, string $reason): void
    {
        $expense = $this->approval->reject($this->submitted($companyId, $id));

        // The web stores no reason for a rejected expense, so it is kept in
        // the record's history. Chatter prints HTML: the typed text is escaped.
        $expense->addMessage([
            'body' => e(__('logistics::models/expense.refused-note', ['reason' => $reason])),
            'type' => 'comment',
        ]);
    }

    /** Locked first, so a second decision finds this one and is refused. */
    protected function submitted(int $companyId, int $id): Expense
    {
        $expense = Expense::query()->where('company_id', $companyId)->lockForUpdate()->findOrFail($id);

        if ($expense->state !== ExpenseState::SUBMITTED) {
            throw ValidationException::withMessages(['decision' => __('support::api.approvals.not-waiting')]);
        }

        return $expense;
    }

    protected function query(int $companyId): Builder
    {
        return Expense::query()
            ->where('company_id', $companyId)
            ->with(['category', 'currency', 'payee', 'creator']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function present(Expense $expense): array
    {
        return [
            'id'           => $expense->getKey(),
            'title'        => $expense->category?->name ?? $expense->getModelTitle(),
            'requested_by' => $expense->creator?->name,
            'requested_at' => $expense->created_at?->toIso8601String(),
            'amount'       => number_format((float) $expense->amount, 2, '.', ''),
            'currency'     => $expense->currency?->name,
            'summary'      => implode(' · ', array_filter([$expense->payee?->name, $expense->description])),
            'state'        => match ($expense->state) {
                ExpenseState::SUBMITTED => 'waiting',
                ExpenseState::REJECTED  => 'refused',
                default                 => $expense->state->value,
            },
            'actions'      => $expense->state === ExpenseState::SUBMITTED ? ['approve', 'refuse'] : [],
        ];
    }
}
