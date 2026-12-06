<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources;

use Systems365\Account\Filament\Resources\TaxGroupResource as BaseTaxGroupResource;
use Systems365\Accounting\Filament\Clusters\Configuration;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\TaxGroupResource\Pages\CreateTaxGroup;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\TaxGroupResource\Pages\EditTaxGroup;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\TaxGroupResource\Pages\ListTaxGroups;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\TaxGroupResource\Pages\ViewTaxGroup;
use Systems365\Accounting\Models\TaxGroup;

class TaxGroupResource extends BaseTaxGroupResource
{
    protected static ?string $model = TaxGroup::class;

    // Reached from the Taxes list, as in Zoho Books (user, 2026-11-14).
    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 7;

    protected static ?string $cluster = Configuration::class;

    public static function getModelLabel(): string
    {
        return __('accounting::filament/clusters/configurations/resources/tax-group.model-label');
    }

    public static function getNavigationLabel(): string
    {
        return __('accounting::filament/clusters/configurations/resources/tax-group.navigation.title');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('accounting::filament/clusters/configurations/resources/tax-group.navigation.group');
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListTaxGroups::route('/'),
            'create' => CreateTaxGroup::route('/create'),
            'view'   => ViewTaxGroup::route('/{record}'),
            'edit'   => EditTaxGroup::route('/{record}/edit'),
        ];
    }
}
