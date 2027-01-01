<?php

namespace Systems365\Purchase\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Systems365\Account\Models\Partner;
use Systems365\Purchase\Enums as PurchaseEnums;
use Systems365\Purchase\Events\OrderCanceled;
use Systems365\Purchase\Events\OrderConfirmed;
use Systems365\Purchase\Events\OrderDrafted;
use Systems365\Purchase\Events\OrderLocked;
use Systems365\Purchase\Events\OrderUnlocked;
use Systems365\Purchase\Mail\VendorPurchaseOrderMail;
use Systems365\Purchase\Models\Order;
use Systems365\Purchase\Settings\OrderSettings;
use Systems365\Purchase\Support\OrderApprovalAccess;
use Systems365\Purchase\Support\PurchasesAccess;
use Systems365\Security\Services\PushNotifications;
use Systems365\Support\Services\CompanyMailer;

class OrderWorkflow
{
    public function __construct(
        protected OrderCalculator $calculator,
        protected ReceiptPlanner $receipts,
        protected DocumentGenerator $documents,
    ) {}

    public function sendRequestForQuotation(Order $record, array $data): Order
    {
        PurchasesAccess::assertForCompany((int) $record->company_id);

        $pdfPath = $this->documents->requestForQuotationPdf($record);

        if (! $this->mailVendors($record, $data, $pdfPath)) {
            return $record;
        }

        $record->update(['state' => PurchaseEnums\OrderState::SENT]);

        $record = $this->calculator->recompute($record);

        $this->attachToChatter($record, $data, $pdfPath);

        return $record;
    }

    public function sendOrder(Order $record, array $data): Order
    {
        PurchasesAccess::assertForCompany((int) $record->company_id);

        $pdfPath = $this->documents->purchaseOrderPdf($record);

        if ($this->mailVendors($record, $data, $pdfPath)) {
            $this->attachToChatter($record, $data, $pdfPath);
        }

        return $record;
    }

    public function countVendorsWithoutEmail(array $vendorIds): int
    {
        return Partner::whereIn('id', $vendorIds)
            ->where(fn ($query) => $query->whereNull('email')->orWhere('email', ''))
            ->count();
    }

    protected function mailVendors(Order $record, array $data, string $pdfPath): int
    {
        // The order's company decides who may receive it, whoever is acting.
        $vendors = Partner::recipientsForCompany((array) $data['vendors'], $record->company_id)
            ->filter(fn (Partner $vendor): bool => filled($vendor->email));

        foreach ($vendors as $vendor) {
            // The order's company's own mail server, when it has one (D16).
            CompanyMailer::deliver((int) $record->company_id, fn ($mailer) => $mailer
                ->to($vendor->email)
                ->send(new VendorPurchaseOrderMail($data['subject'], $data['message'], $pdfPath)));
        }

        return $vendors->count();
    }

    protected function attachToChatter(Order $record, array $data, string $pdfPath): void
    {
        $message = $record->addMessage([
            'body' => Str::markdown($data['message']),
            'type' => 'comment',
        ]);

        $record->addAttachments([$pdfPath], ['message_id' => $message->id]);
    }

    public function confirm(Order $record): Order
    {
        PurchasesAccess::assertForCompany((int) $record->company_id);

        $settings = settings(OrderSettings::class);

        $needsApproval = $settings->enable_order_approval
            && $record->total_amount >= $settings->order_validation_amount;

        if (! $needsApproval || $this->canApprove(Auth::user(), (int) $record->company_id)) {
            return $this->approve($record, $settings);
        }

        $record->update(['state' => PurchaseEnums\OrderState::TO_APPROVE]);

        // Phone alert (2026-12-31) to those who may approve it in the app's
        // inbox (OrderApprovalAccess through ApprovalInbox), never the clerk
        // who confirmed. The order number only: approvers see it there.
        app(PushNotifications::class)->toApprovers(
            (int) $record->company_id,
            'purchase_order',
            (int) $record->getKey(),
            'purchases::push.order-waiting.title',
            'purchases::push.order-waiting.body',
            ['order' => (string) $record->name],
            exceptUserId: Auth::id(),
        );

        return $this->calculator->recompute($record);
    }

    /**
     * Confirms an order made from a confirmed vendor bill (OrderFromBill).
     * The bill is the approval: the purchase already happened and the money
     * is owed, so the order-approval threshold would only park the order at
     * "To approve" with no receipt, and the goods would never reach stock.
     * Not for orders entered on the purchase screens.
     */
    public function approveFromBill(Order $record): Order
    {
        PurchasesAccess::assertForCompany((int) $record->company_id);

        return $this->approve($record, settings(OrderSettings::class));
    }

    protected function approve(Order $record, OrderSettings $settings): Order
    {
        $record->update([
            'state' => $settings->enable_lock_confirmed_orders
                ? PurchaseEnums\OrderState::DONE
                : PurchaseEnums\OrderState::PURCHASE,
            'approved_at' => now(),
        ]);

        $record = $this->calculator->recompute($record);

        $this->receipts->planForOrder($record);

        $this->calculator->refreshReceiptStatus($record->refresh())->save();

        $record = $record->refresh();

        OrderConfirmed::dispatch($record);

        return $record;
    }

    /**
     * UF-047 (#1909): its own permission in the order's company, never the
     * record-visibility setting (OrderApprovalAccess).
     */
    public function canApprove($user, ?int $companyId): bool
    {
        return app(OrderApprovalAccess::class)->allows($user, $companyId);
    }

    public function cancel(Order $record): Order
    {
        PurchasesAccess::assertForCompany((int) $record->company_id);

        $record->update([
            'state'                   => PurchaseEnums\OrderState::CANCELED,
            'mail_reminder_confirmed' => false,
        ]);

        $record = $this->calculator->recompute($record);

        $this->receipts->cancelOperations($record);

        OrderCanceled::dispatch($record);

        return $record;
    }

    public function backToDraft(Order $record): Order
    {
        PurchasesAccess::assertForCompany((int) $record->company_id);

        return $this->transitionTo($record, PurchaseEnums\OrderState::DRAFT, OrderDrafted::class);
    }

    public function lock(Order $record): Order
    {
        PurchasesAccess::assertForCompany((int) $record->company_id);

        return $this->transitionTo($record, PurchaseEnums\OrderState::DONE, OrderLocked::class);
    }

    public function unlock(Order $record): Order
    {
        PurchasesAccess::assertForCompany((int) $record->company_id);

        return $this->transitionTo($record, PurchaseEnums\OrderState::PURCHASE, OrderUnlocked::class);
    }

    protected function transitionTo(Order $record, $state, string $event): Order
    {
        $record->update(['state' => $state]);

        $record = $this->calculator->recompute($record);

        $event::dispatch($record);

        return $record;
    }
}
