<?php

namespace Systems365\Accounting\Filament\Clusters\Customers\Resources;

use Filament\Actions\Action;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Systems365\Account\Filament\Resources\InvoiceResource as BaseInvoiceResource;
use Systems365\Accounting\Filament\Clusters\Customers;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\InvoiceResource\Pages\CreateInvoice;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\InvoiceResource\Pages\EditInvoice;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\InvoiceResource\Pages\ListInvoices;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\InvoiceResource\Pages\ManagePayments;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\InvoiceResource\Pages\ViewInvoice;
use Systems365\Accounting\Livewire\InvoiceSummary;
use Systems365\Accounting\Models\Invoice;
use Systems365\Support\Filament\Forms\Components\Repeater;

class InvoiceResource extends BaseInvoiceResource
{
    protected static ?string $model = Invoice::class;

    protected static bool $shouldRegisterNavigation = true;

    protected static bool $isGloballySearchable = true;

    protected static ?string $cluster = Customers::class;

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('accounting::filament/clusters/customers/resources/invoice.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('accounting::filament/clusters/customers/resources/invoice.navigation.title');
    }

    public static function getSummaryComponent()
    {
        return InvoiceSummary::class;
    }

    public static function getProductRepeater(): Repeater
    {
        return parent::getProductRepeater()
            ->extraItemActions([
                Action::make('openProduct')
                    ->tooltip(__('accounting::filament/clusters/customers/resources/invoice.form.tabs.invoice-lines.repeater.products.actions.open-product.tooltip'))
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->url(fn (array $arguments, Get $get): ?string => ProductResource::getUrl('edit', [
                        'record' => $get("products.{$arguments['item']}.product_id"),
                    ]))
                    ->openUrlInNewTab()
                    ->visible(fn (array $arguments, Get $get): bool => filled($get("products.{$arguments['item']}.product_id"))),
            ]);
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            ViewInvoice::class,
            EditInvoice::class,
            ManagePayments::class,
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index'    => ListInvoices::route('/'),
            'create'   => CreateInvoice::route('/create'),
            'view'     => ViewInvoice::route('/{record}'),
            'edit'     => EditInvoice::route('/{record}/edit'),
            'payments' => ManagePayments::route('/{record}/payments'),
        ];
    }
}
