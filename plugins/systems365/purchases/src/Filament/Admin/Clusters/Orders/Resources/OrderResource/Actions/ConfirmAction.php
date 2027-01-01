<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\OrderResource\Actions;

use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Systems365\PluginManager\Package;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Facades\PurchaseOrder;
use Systems365\Purchase\Models\CompanySetting;
use Systems365\Purchase\Models\Order;
use Systems365\Purchase\Support\OrderEditAccess;
use Throwable;

class ConfirmAction extends Action
{
    protected bool|Closure $hasDatabaseTransactions = true;

    public static function getDefaultName(): ?string
    {
        return 'purchases.orders.confirm';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('purchases::filament/admin/clusters/orders/resources/order/actions/confirm.label'))
            // Plan 10 D4 (user 2026-11-27): keep "Are you sure?".
            ->requiresConfirmation()
            ->color(fn (): string => $this->getRecord()->state === OrderState::DRAFT ? 'gray' : 'primary')
            // "Goods received" (TRACE365, user 2026-11-30): ticked, confirming
            // also validates the receipts so stock rises at once. Unticked,
            // the receipt waits for the warehouse as before.
            ->schema(fn (): array => Package::isPluginInstalled('inventories') ? [
                Checkbox::make('goods_received')
                    ->label(__('purchases::filament/admin/clusters/orders/resources/order/actions/goods-received.on-confirm'))
                    // The company's choice (Purchase settings), on by default.
                    ->default(fn (): bool => CompanySetting::forCompany((int) ($this->getRecord()->company_id ?: current_company_id()))->goods_received_on_confirm),
            ] : [])
            // Edit rights on the order, not only its state: a view-only user
            // could confirm, cancel or bill it (upstream #1887, UF-046d).
            ->authorize(fn (): bool => OrderEditAccess::mayChange($this->getRecord()))
            ->action(function (Order $record, Component $livewire, array $data): void {
                // Repeated here: a crafted Livewire call reaches the closure.
                abort_unless(OrderEditAccess::mayChange($record), 403);

                try {
                    $record = PurchaseOrder::confirmPurchaseOrder($record);

                    if (($data['goods_received'] ?? false) && in_array($record->state, [OrderState::PURCHASE, OrderState::DONE], true)) {
                        GoodsReceivedAction::receiveAndReport($record);
                    }

                    $livewire->updateForm();

                    Notification::make()
                        ->title(__('purchases::filament/admin/clusters/orders/resources/order/actions/confirm.action.notification.success.title'))
                        ->body(__('purchases::filament/admin/clusters/orders/resources/order/actions/confirm.action.notification.success.body'))
                        ->success()
                        ->send();
                } catch (Throwable $e) {
                    Notification::make()
                        ->danger()
                        ->body($e->getMessage())
                        ->send();

                    $this->halt(shouldRollBackDatabaseTransaction: true);
                }
            })
            ->visible(function () {
                $record = $this->getRecord();

                $user = Auth::user();

                if (in_array($record->state, [
                    OrderState::PURCHASE,
                    OrderState::DONE,
                    OrderState::CANCELED,
                ])) {
                    return false;
                }

                if (PurchaseOrder::canUserApprove($user, (int) $record->company_id)) {
                    return true;
                }

                return $record->state === OrderState::DRAFT;
            });
    }
}
