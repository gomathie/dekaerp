<?php

namespace Systems365\Purchase\Filament\Customer\Clusters\Account\Resources;

use Systems365\Purchase\Filament\Customer\Clusters\Account\Resources\QuotationResource\Pages\ListQuotations;
use Systems365\Purchase\Filament\Customer\Clusters\Account\Resources\QuotationResource\Pages\ViewQuotation;
use Systems365\Purchase\Models\CustomerPurchaseOrder as PurchaseOrder;

class QuotationResource extends OrderResource
{
    protected static ?string $model = PurchaseOrder::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?int $navigationSort = 1;

    protected static bool $shouldRegisterNavigation = true;

    public static function getNavigationLabel(): string
    {
        return __('purchases::filament/customer/clusters/account/resources/quotation.navigation.title');
    }

    public static function getModelLabel(): string
    {
        return __('purchases::filament/customer/clusters/account/resources/quotation.navigation.title');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQuotations::route('/'),
            'view'  => ViewQuotation::route('/{record}'),
        ];
    }
}
