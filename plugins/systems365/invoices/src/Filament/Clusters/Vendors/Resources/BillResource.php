<?php

namespace Systems365\Invoice\Filament\Clusters\Vendors\Resources;

use Filament\Actions\Action;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Systems365\Account\Filament\Resources\BillResource as BaseBillResource;
use Systems365\Invoice\Filament\Clusters\Vendors;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\BillResource\Pages\CreateBill;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\BillResource\Pages\EditBill;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\BillResource\Pages\ListBills;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\BillResource\Pages\ManagePayments;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\BillResource\Pages\ViewBill;
use Systems365\Invoice\Livewire\InvoiceSummary;
use Systems365\Invoice\Models\Bill;
use Systems365\Support\Filament\Forms\Components\Repeater;

class BillResource extends BaseBillResource
{
    protected static ?string $model = Bill::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static bool $shouldRegisterNavigation = true;

    protected static bool $isGloballySearchable = true;

    protected static ?int $navigationSort = 1;

    protected static ?string $cluster = Vendors::class;

    public static function getNavigationGroup(): ?string
    {
        return null;
    }

    public static function getModelLabel(): string
    {
        return __('invoices::filament/clusters/vendors/resources/bill.title');
    }

    /**
     * "Bills to pay" beside "Expenses" (user, 2026-12-02; was "Supplier
     * bills (pay later)" from 2026-11-30): staff read "supplier bill" as
     * anything a supplier sends, electricity included. The name says the
     * one thing that decides: whether it is still owed.
     */
    public static function getNavigationLabel(): string
    {
        return __('invoices::filament/clusters/vendors/resources/bill.navigation.label');
    }

    public static function getSummaryComponent()
    {
        return InvoiceSummary::class;
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            ViewBill::class,
            EditBill::class,
            ManagePayments::class,
        ]);
    }

    public static function getProductRepeater(): Repeater
    {
        return parent::getProductRepeater()
            ->extraItemActions([
                Action::make('openProduct')
                    ->tooltip(__('invoices::filament/clusters/vendors/resources/bill.actions.open-product.tooltip'))
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->url(
                        fn (array $arguments, Get $get): ?string => ProductResource::getUrl('edit', [
                            'record' => $get("products.{$arguments['item']}.product_id"),
                        ])
                    )
                    ->openUrlInNewTab()
                    ->visible(
                        fn (array $arguments, Get $get): bool => filled($get("products.{$arguments['item']}.product_id"))
                    ),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'    => ListBills::route('/'),
            'create'   => CreateBill::route('/create'),
            'edit'     => EditBill::route('/{record}/edit'),
            'view'     => ViewBill::route('/{record}'),
            'payments' => ManagePayments::route('/{record}/payments'),
        ];
    }
}
