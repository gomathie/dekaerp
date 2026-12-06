<?php

namespace Systems365\Purchase\Filament;

use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Filament\Resources\BillResource\Support\BillSchemaRegistry;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\MoveLine;
use Systems365\PluginManager\Package;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\OrderResource\Actions\GoodsReceivedAction;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderResource;
use Systems365\Purchase\Models\LandedCost;
use Systems365\Purchase\Models\OrderLine;
use Systems365\Purchase\Models\PurchaseOrder;
use Systems365\Purchase\Services\GoodsReceiver;
use Systems365\Purchase\Services\LandedCosts;
use Systems365\Purchase\Support\PurchasesAccess;

/**
 * The purchase order and its goods on the vendor bill view (U111, user
 * 2026-12-02: "any bill linked to an order", with a Goods received button).
 * A bill that made its own order (OrderFromBill) did so silently; a bill made
 * from an order did not say which. Contributed through BillSchemaRegistry
 * because Accounts must not reference Purchases.
 *
 * Orders are read through their own scopes: someone who may not see an order
 * sees no entry, rather than its number. Receiving goes through GoodsReceiver,
 * the same rule as the order's own button, which re-checks the module, the
 * order's state and the user's right to change the order.
 *
 * Registered from PurchaseServiceProvider.
 */
class BillContributions
{
    public const LANG = 'purchases::filament/contributions/bill';

    /**
     * packageBooted() can run more than once and the registry is static, so
     * this must land only once or the entries are rendered twice.
     */
    protected static bool $registered = false;

    public static function register(): void
    {
        if (static::$registered) {
            return;
        }

        static::$registered = true;

        // Checked when the view is built: registration runs at boot for every
        // installation, and Purchases' tables exist only once it is installed.
        BillSchemaRegistry::infolist('general.after', fn (): array => Package::isPluginInstalled('purchases') ? [
            static::linkedOrderEntry(),
            static::goodsEntry(),
            static::landedCostsEntry(),
            static::goodsReceivedActions(),
        ] : []);
    }

    /**
     * Landed costs added from this bill (I2): amount and shipments, so the
     * bill says where its freight or duty went.
     */
    protected static function landedCostsEntry(): TextEntry
    {
        return TextEntry::make('purchase_landed_costs')
            ->label(__(LandedCosts::LANG.'.applied'))
            ->icon('heroicon-o-truck')
            ->state(fn (Move $record): array => static::appliedLandedCosts((int) $record->company_id, (int) $record->getKey()))
            ->listWithLineBreaks()
            ->visible(fn (Move $record): bool => static::applies($record) && app(LandedCosts::class)->activeFor((int) $record->company_id, (int) $record->getKey())->isNotEmpty());
    }

    /**
     * "12.50 → PO/00002 (by weight)" per landed cost in force from a
     * document; shared with the expense view.
     *
     * @return list<string>
     */
    public static function appliedLandedCosts(int $companyId, int $sourceMoveId): array
    {
        $splits = LandedCosts::splitOptions();

        return app(LandedCosts::class)->activeFor($companyId, $sourceMoveId)
            ->map(fn (LandedCost $landedCost): string => number_format($landedCost->amount, 2)
                .' → '.$landedCost->orders->pluck('name')->implode(', ')
                .' ('.($splits[$landedCost->split_method] ?? $landedCost->split_method).')')
            ->all();
    }

    /**
     * "Add to stock cost" (I2, user 2026-12-02): the bill's freight, duty or
     * clearing lines go into the stock cost of the shipment(s) they belong
     * to. Every rule is in LandedCosts; this only asks and reports.
     */
    protected static function addLandedCostAction(): Action
    {
        return Action::make('billAddLandedCost')
            ->label(__(LandedCosts::LANG.'.label'))
            ->icon('heroicon-o-plus-circle')
            ->color('gray')
            ->modalHeading(__(LandedCosts::LANG.'.heading'))
            ->modalDescription(__(LandedCosts::LANG.'.description'))
            ->modalSubmitActionLabel(__(LandedCosts::LANG.'.submit'))
            ->schema(fn (Move $record): array => [
                CheckboxList::make('lines')
                    ->label(__(LandedCosts::LANG.'.lines'))
                    ->options(app(LandedCosts::class)->chargeLines($record)
                        ->mapWithKeys(fn (MoveLine $line): array => [$line->getKey() => static::chargeLabel($line)])
                        ->all())
                    ->default(app(LandedCosts::class)->chargeLines($record)->modelKeys())
                    ->required(),
                // One split per charge (user 2026-12-02): freight by weight,
                // duty by value; each starts on what that charge used last.
                ...app(LandedCosts::class)->chargeLines($record)->map(fn (MoveLine $line): Select => Select::make('splits.'.$line->getKey())
                    ->label(__(LandedCosts::LANG.'.split-for', ['charge' => static::chargeLabel($line)]))
                    ->options(LandedCosts::splitOptions())
                    ->default(app(LandedCosts::class)->defaultSplit($line))
                    ->selectablePlaceholder(false)
                    ->required())->all(),
                static::shipmentSelect((int) $record->company_id, app(LandedCosts::class)->ownOrderIds($record))
                    ->default(app(LandedCosts::class)->defaultShipments($record)),
            ])
            ->visible(fn (Move $record): bool => static::applies($record)
                && app(LandedCosts::class)->offered($record)
                && app(LandedCosts::class)->mayApply($record))
            ->action(function (Move $record, array $data): void {
                try {
                    app(LandedCosts::class)->apply($record, (array) ($data['lines'] ?? []), (array) ($data['orders'] ?? []), (array) ($data['splits'] ?? []));
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->body(collect($exception->errors())->flatten()->first())->send();

                    return;
                }

                Notification::make()->success()->title(__(LandedCosts::LANG.'.done'))->send();
            });
    }

    public static function chargeLabel(MoveLine $line): string
    {
        return trim(($line->name ?: '—').' · '.number_format((float) $line->balance, 2));
    }

    /** The shipment picker, shared with the expense view. */
    public static function shipmentSelect(int $companyId, array $first = []): Select
    {
        return Select::make('orders')
            ->label(__(LandedCosts::LANG.'.orders'))
            ->helperText(__(LandedCosts::LANG.'.orders-hint'))
            ->multiple()
            ->searchable()
            ->options(app(LandedCosts::class)->shipmentOptions($companyId, $first))
            ->required();
    }

    protected static function linkedOrderEntry(): TextEntry
    {
        return TextEntry::make('linked_purchase_orders')
            ->label(__(self::LANG.'.linked-order.label'))
            ->icon('heroicon-o-shopping-cart')
            ->state(fn (Move $record): array => static::linkedOrders($record)->pluck('name')->all())
            ->url(function (Move $record): ?string {
                $order = static::linkedOrders($record)->first();

                return $order && Gate::allows('view', $order)
                    ? PurchaseOrderResource::getUrl('view', ['record' => $order])
                    : null;
            })
            ->badge()
            ->visible(fn (Move $record): bool => static::applies($record) && static::linkedOrders($record)->isNotEmpty());
    }

    /**
     * Whether the goods have come in: waiting while any linked order has an
     * open receipt. Hidden for services and without Inventory.
     */
    protected static function goodsEntry(): TextEntry
    {
        return TextEntry::make('purchase_order_goods')
            ->label(__(self::LANG.'.goods.label'))
            ->icon('heroicon-o-archive-box')
            ->badge()
            ->state(fn (Move $record): string => static::waitingOrders($record)->isNotEmpty()
                ? __(self::LANG.'.goods.waiting')
                : __(self::LANG.'.goods.received'))
            ->color(fn (Move $record): string => static::waitingOrders($record)->isNotEmpty() ? 'warning' : 'success')
            ->visible(fn (Move $record): bool => static::applies($record) && static::hasReceipts($record));
    }

    protected static function goodsReceivedActions(): Actions
    {
        return Actions::make([
            Action::make('billGoodsReceived')
                ->label(__('purchases::filament/admin/clusters/orders/resources/order/actions/goods-received.label'))
                ->icon('heroicon-o-archive-box-arrow-down')
                ->color('success')
                ->requiresConfirmation()
                ->modalDescription(__(self::LANG.'.goods.confirm'))
                ->visible(fn (Move $record): bool => static::applies($record) && static::receivableOrders($record)->isNotEmpty())
                ->action(function (Move $record): void {
                    // GoodsReceiver re-checks module, state and the right to
                    // change each order: visibility is not authorization.
                    foreach (static::receivableOrders($record) as $order) {
                        GoodsReceivedAction::receiveAndReport($order);
                    }
                }),
            static::addLandedCostAction(),
        ])->key('purchaseOrderGoods');
    }

    protected static function applies(Move $record): bool
    {
        return $record->isPurchaseDocument() && PurchasesAccess::enabledForCompany((int) $record->company_id);
    }

    /**
     * Orders the bill pays for, whether it was made from them (bill lines
     * point at their lines, Biller) or made them (OrderFromBill, also
     * attached); cancelled ones left out.
     *
     * @return Collection<int, PurchaseOrder>
     */
    protected static function linkedOrders(Move $record): Collection
    {
        $fromLines = OrderLine::query()
            ->whereIn('id', MoveLine::query()->where('move_id', $record->getKey())->whereNotNull('purchase_order_line_id')->select('purchase_order_line_id'))
            ->select('order_id');

        return PurchaseOrder::query()
            ->where(fn ($query) => $query
                ->whereHas('accountMoves', fn ($moves) => $moves->whereKey($record->getKey()))
                ->orWhereIn('id', $fromLines))
            ->where('state', '!=', OrderState::CANCELED)
            ->orderBy('id')
            ->get(['id', 'name', 'company_id', 'state']);
    }

    protected static function hasReceipts(Move $record): bool
    {
        return Package::isPluginInstalled('inventories')
            && static::linkedOrders($record)->contains(fn (PurchaseOrder $order): bool => $order->operations()->exists());
    }

    /** @return Collection<int, PurchaseOrder> */
    protected static function waitingOrders(Move $record): Collection
    {
        if (! Package::isPluginInstalled('inventories')) {
            return collect();
        }

        $receiver = app(GoodsReceiver::class);

        return static::linkedOrders($record)
            ->filter(fn (PurchaseOrder $order): bool => in_array($order->state, [OrderState::PURCHASE, OrderState::DONE], true)
                && $receiver->hasOpenReceipts($order))
            ->values();
    }

    /** Waiting orders this user may change: only then is the button offered. */
    protected static function receivableOrders(Move $record): Collection
    {
        return static::waitingOrders($record)->filter(fn (PurchaseOrder $order): bool => Gate::allows('update', $order))->values();
    }
}
