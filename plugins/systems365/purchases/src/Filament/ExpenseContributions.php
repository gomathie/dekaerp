<?php

namespace Systems365\Purchase\Filament;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Models\Expense;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\ExpenseResource\Support\ExpenseSchemaRegistry;
use Systems365\PluginManager\Package;
use Systems365\Purchase\Services\LandedCosts;

/**
 * Duty or port charges paid without a supplier bill (I2, user 2026-12-02):
 * "Add to stock cost" on an expense puts it into the stock cost of the
 * shipment it belongs to, as a bill's charges are. Every rule is in
 * LandedCosts; this only asks and reports. Contributed through
 * ExpenseSchemaRegistry because Invoices must not reference Purchases.
 *
 * Registered from PurchaseServiceProvider.
 */
class ExpenseContributions
{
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

        ExpenseSchemaRegistry::infolist('general.after', fn (): array => Package::isPluginInstalled('purchases') ? [
            TextEntry::make('purchase_landed_costs')
                ->label(__(LandedCosts::LANG.'.applied'))
                ->icon('heroicon-o-truck')
                ->state(fn (Expense $record): array => $record->move_id
                    ? BillContributions::appliedLandedCosts((int) $record->company_id, (int) $record->move_id)
                    : [])
                ->listWithLineBreaks()
                ->visible(fn (Expense $record): bool => $record->move_id !== null
                    && app(LandedCosts::class)->activeFor((int) $record->company_id, (int) $record->move_id)->isNotEmpty())
                ->columnSpanFull(),
            Actions::make([
                Action::make('expenseAddLandedCost')
                    ->label(__(LandedCosts::LANG.'.label'))
                    ->icon('heroicon-o-plus-circle')
                    ->color('gray')
                    ->modalHeading(__(LandedCosts::LANG.'.heading'))
                    ->modalDescription(__(LandedCosts::LANG.'.description-expense'))
                    ->modalSubmitActionLabel(__(LandedCosts::LANG.'.submit'))
                    ->schema(fn (Expense $record): array => [
                        Select::make('split')
                            ->label(__(LandedCosts::LANG.'.split-label'))
                            ->options(LandedCosts::splitOptions())
                            ->default(($line = app(LandedCosts::class)->expenseLine($record)) ? app(LandedCosts::class)->defaultSplit($line) : null)
                            ->selectablePlaceholder(false)
                            ->required(),
                        BillContributions::shipmentSelect((int) $record->company_id),
                    ])
                    ->visible(fn (Expense $record): bool => app(LandedCosts::class)->offeredForExpense($record)
                        && app(LandedCosts::class)->mayApplyExpense($record))
                    ->action(function (Expense $record, array $data): void {
                        try {
                            app(LandedCosts::class)->applyExpense($record, (array) ($data['orders'] ?? []), $data['split'] ?? null);
                        } catch (ValidationException $exception) {
                            Notification::make()->danger()->body(collect($exception->errors())->flatten()->first())->send();

                            return;
                        }

                        Notification::make()->success()->title(__(LandedCosts::LANG.'.done'))->send();
                    }),
            ])->key('expenseLandedCost')->columnSpanFull(),
        ] : []);
    }
}
