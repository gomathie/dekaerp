<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources;

use Systems365\Account\Filament\Resources\IncotermResource as BaseIncotermResource;
use Systems365\Accounting\Filament\Clusters\Configuration;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\IncotermResource\Pages\ManageIncoterms;
use Systems365\Accounting\Models\Incoterm;

class IncotermResource extends BaseIncotermResource
{
    protected static ?string $model = Incoterm::class;

    protected static bool $shouldRegisterNavigation = true;

    protected static ?int $navigationSort = 2;

    protected static ?string $cluster = Configuration::class;

    public static function getModelLabel(): string
    {
        return __('accounting::filament/clusters/configurations/resources/incoterm.model-label');
    }

    public static function getNavigationLabel(): string
    {
        return __('accounting::filament/clusters/configurations/resources/incoterm.navigation.title');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('accounting::filament/clusters/configurations/resources/incoterm.navigation.group');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageIncoterms::route('/'),
        ];
    }
}
