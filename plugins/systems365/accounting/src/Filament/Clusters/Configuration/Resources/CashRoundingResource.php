<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources;

use Systems365\Account\Filament\Resources\CashRoundingResource as BaseCashRoundingResource;
use Systems365\Accounting\Filament\Clusters\Configuration;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\CashRoundingResource\Pages\ListCashRoundings;
use Systems365\Accounting\Models\CashRounding;

class CashRoundingResource extends BaseCashRoundingResource
{
    protected static ?string $model = CashRounding::class;

    protected static bool $shouldRegisterNavigation = true;

    protected static ?int $navigationSort = 9;

    protected static ?string $cluster = Configuration::class;

    public static function getModelLabel(): string
    {
        return __('accounting::filament/clusters/configurations/resources/cash-rounding.model-label');
    }

    public static function getNavigationLabel(): string
    {
        return __('accounting::filament/clusters/configurations/resources/cash-rounding.navigation.title');
    }

    public static function getNavigationGroup(): string
    {
        return __('accounting::filament/clusters/configurations/resources/cash-rounding.navigation.group');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCashRoundings::route('/'),
        ];
    }
}
