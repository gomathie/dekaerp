<?php

namespace Systems365\Invoice\Filament\Clusters\Configuration\Resources;

use Systems365\Account\Filament\Resources\TaxResource as BaseTaxResource;
use Systems365\Invoice\Filament\Clusters\Configuration;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\TaxResource\Pages\CreateTax;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\TaxResource\Pages\EditTax;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\TaxResource\Pages\ListTaxes;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\TaxResource\Pages\ManageDistributionForInvoice;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\TaxResource\Pages\ManageDistributionForRefund;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\TaxResource\Pages\ViewTax;
use Systems365\Invoice\Models\Tax;

class TaxResource extends BaseTaxResource
{
    protected static ?string $model = Tax::class;

    protected static bool $shouldRegisterNavigation = true;

    protected static ?int $navigationSort = 8;

    protected static ?string $cluster = Configuration::class;

    public static function getModelLabel(): string
    {
        return __('invoices::filament/clusters/configurations/resources/tax.model-label');
    }

    public static function getNavigationLabel(): string
    {
        return __('invoices::filament/clusters/configurations/resources/tax.navigation.title');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('invoices::filament/clusters/configurations/resources/tax.navigation.group');
    }

    public static function getPages(): array
    {
        return [
            'index'                           => ListTaxes::route('/'),
            'create'                          => CreateTax::route('/create'),
            'view'                            => ViewTax::route('/{record}'),
            'edit'                            => EditTax::route('/{record}/edit'),
            'manage-distribution-for-invoice' => ManageDistributionForInvoice::route('/{record}/manage-distribution-for-invoice'),
            'manage-distribution-for-refunds' => ManageDistributionForRefund::route('/{record}/manage-distribution-for-refunds'),
        ];
    }
}
