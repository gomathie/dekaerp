<?php

namespace Systems365\Contact\Filament\Clusters\Configurations\Resources;

use Systems365\Contact\Filament\Clusters\Configurations;
use Systems365\Contact\Filament\Clusters\Configurations\Resources\IndustryResource\Pages\ManageIndustries;
use Systems365\Contact\Models\Industry;
use Systems365\Partner\Filament\Resources\IndustryResource as BaseIndustryResource;

class IndustryResource extends BaseIndustryResource
{
    protected static ?string $model = Industry::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office';

    protected static bool $shouldRegisterNavigation = true;

    protected static ?int $navigationSort = 3;

    protected static ?string $cluster = Configurations::class;

    public static function getNavigationLabel(): string
    {
        return __('contacts::filament/clusters/configurations/resources/industry.navigation.title');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageIndustries::route('/'),
        ];
    }
}
