<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\OrderResource\Actions;

use Exception;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Systems365\Account\Models\Partner;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Facades\PurchaseOrder;
use Systems365\Purchase\Models\Order;
use Systems365\Purchase\Support\OrderEditAccess;

class SendPOEmailAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'purchases.orders.send-po-email';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(fn (Order $record) => __('purchases::filament/admin/clusters/orders/resources/order/actions/send-po-email.label'))
            ->schema(fn (Order $record) => [
                Select::make('vendors')
                    ->label(__('purchases::filament/admin/clusters/orders/resources/order/actions/send-po-email.form.fields.to'))
                    ->options(fn () => Partner::get()->mapWithKeys(fn ($partner) => [
                        $partner->id => $partner->email
                            ? "{$partner->name} <{$partner->email}>"
                            : $partner->name,
                    ])->toArray())
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->default([$record->partner_id]),

                TextInput::make('subject')
                    ->label(__('purchases::filament/admin/clusters/orders/resources/order/actions/send-po-email.form.fields.subject'))
                    ->required()
                    ->default("Purchase Order #{$record->name}"),

                MarkdownEditor::make('message')
                    ->label(__('purchases::filament/admin/clusters/orders/resources/order/actions/send-po-email.form.fields.message'))
                    ->required()
                    ->default(function () use ($record) {
                        $userName = Auth::user()->name;

                        return <<<MD
Dear **{$record->partner->name}**

Here is in attachment a purchase order **{$record->name}** amounting to **{$record->total_amount}**.

The receipt is expected for **{$record->planned_at}**.

Could you please acknowledge the receipt of this order?

Best regards,

--
{$userName}
MD;
                    }),

                FileUpload::make('attachment')
                    ->hiddenLabel()
                    ->disk('public')
                    ->default(fn () => PurchaseOrder::generatePurchaseOrderPdf($record))
                    ->acceptedFileTypes([
                        'image/*',
                        'application/pdf',
                    ])
                    ->downloadable()
                    ->openable(),
            ])
            // Edit rights on the order, not only its state: a view-only user
            // could confirm, cancel or bill it (upstream #1887, UF-046d).
            ->authorize(fn (): bool => OrderEditAccess::mayChange($this->getRecord()))
            ->action(function (array $data, Order $record, Component $livewire) {
                // Repeated here: a crafted Livewire call reaches the closure.
                abort_unless(OrderEditAccess::mayChange($record), 403);

                try {
                    $record = PurchaseOrder::sendPurchaseOrder($record, $data);
                } catch (Exception $e) {
                    Notification::make()
                        ->body($e->getMessage())
                        ->danger()
                        ->send();

                    return;
                }

                $livewire->updateForm();

                $missing = PurchaseOrder::countVendorsWithoutEmail($data['vendors']);

                $status = match (true) {
                    $missing === count($data['vendors']) => 'danger',
                    $missing === 0                       => 'success',
                    default                              => 'warning',
                };

                Notification::make()
                    ->title(__("purchases::filament/admin/clusters/orders/resources/order/actions/send-po-email.action.notification.{$status}.title"))
                    ->body(__("purchases::filament/admin/clusters/orders/resources/order/actions/send-po-email.action.notification.{$status}.body"))
                    ->status($status)
                    ->send();
            })
            ->color(fn (Order $record): string => $record->state === OrderState::DRAFT ? 'primary' : 'gray')
            ->visible(fn (Order $record) => $record->state == OrderState::PURCHASE);
    }
}
