<?php

namespace Systems365\Purchase\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\MoveState;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Models\PurchaseOrder;
use Systems365\Purchase\Services\OrderWorkflow;
use Systems365\Security\Models\User;
use Systems365\Support\Contracts\ApprovalType;

/**
 * Purchase orders parked at "To approve" in the app's approvals. Approving is
 * the web's Confirm by someone who may approve; refusing is the web's Cancel,
 * the only way an order is turned down there, with the reason kept as a note
 * on the order.
 */
class OrderApprovals implements ApprovalType
{
    public function __construct(protected OrderWorkflow $orders) {}

    public function waiting(User $user, int $companyId): array
    {
        return $this->query($companyId)
            ->where('state', OrderState::TO_APPROVE)
            ->orderBy('created_at')
            ->limit(100)
            ->get()
            ->filter(fn (PurchaseOrder $order): bool => $this->mayDecide($user, $order))
            ->map(fn (PurchaseOrder $order): array => $this->present($order))
            ->values()
            ->all();
    }

    public function item(User $user, int $companyId, int $id): ?array
    {
        $order = $this->query($companyId)->find($id);

        return $order && $this->mayDecide($user, $order) ? $this->present($order) : null;
    }

    public function approve(User $user, int $companyId, int $id): void
    {
        $this->orders->confirm($this->locked($user, $companyId, $id));
    }

    public function refuse(User $user, int $companyId, int $id, string $reason): void
    {
        $order = $this->locked($user, $companyId, $id);

        // The same two stops as the web's Cancel button.
        if ($order->lines->contains(fn ($line): bool => $line->qty_received > 0)
            || $order->accountMoves->contains(fn ($move): bool => $move->state !== MoveState::CANCEL)) {
            throw ValidationException::withMessages(['decision' => __('purchases::approvals.has-goods-or-bills')]);
        }

        $this->orders->cancel($order);

        // Chatter prints its body as HTML, so the typed reason is escaped.
        $order->addMessage([
            'body' => e(__('purchases::approvals.refused-note', ['reason' => $reason])),
            'type' => 'comment',
        ]);
    }

    /**
     * The order row is locked first: two phones deciding together run one
     * after the other, and the second finds it decided.
     */
    protected function locked(User $user, int $companyId, int $id): PurchaseOrder
    {
        $order = PurchaseOrder::query()->where('company_id', $companyId)->lockForUpdate()->findOrFail($id);

        abort_unless($this->mayDecide($user, $order), 404);

        if ($order->state !== OrderState::TO_APPROVE) {
            throw ValidationException::withMessages(['decision' => __('support::api.approvals.not-waiting')]);
        }

        return $order;
    }

    /** ConfirmAction's rule: may edit this order, and may approve. */
    protected function mayDecide(User $user, PurchaseOrder $order): bool
    {
        return PurchasesAccess::enabledForCompany((int) $order->company_id)
            && $user->can('update', $order)
            && $this->orders->canApprove($user, (int) $order->company_id);
    }

    protected function query(int $companyId): Builder
    {
        return PurchaseOrder::query()
            ->where('company_id', $companyId)
            ->with(['partner', 'currency', 'user', 'creator']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function present(PurchaseOrder $order): array
    {
        $waiting = $order->state === OrderState::TO_APPROVE;

        return [
            'id'           => $order->getKey(),
            'title'        => $order->name,
            'requested_by' => $order->user?->name ?? $order->creator?->name,
            'requested_at' => $order->created_at?->toIso8601String(),
            'amount'       => number_format((float) $order->total_amount, 2, '.', ''),
            'currency'     => $order->currency?->name,
            'summary'      => $order->partner?->name,
            'state'        => match ($order->state) {
                OrderState::TO_APPROVE                  => 'waiting',
                OrderState::PURCHASE, OrderState::DONE  => 'approved',
                OrderState::CANCELED                    => 'refused',
                default                                 => $order->state->value,
            },
            'actions'      => $waiting ? ['approve', 'refuse'] : [],
        ];
    }
}
