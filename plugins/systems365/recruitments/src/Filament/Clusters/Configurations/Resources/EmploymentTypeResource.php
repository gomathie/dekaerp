<?php

namespace Systems365\Recruitment\Filament\Clusters\Configurations\Resources;

use Systems365\Employee\Filament\Clusters\Configurations\Resources\EmploymentTypeResource as BaseEmploymentTypeResource;
use Systems365\Recruitment\Filament\Clusters\Configurations;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\EmploymentTypeResource\Pages\ListEmploymentTypes;
use Systems365\Recruitment\Models\EmploymentType;

class EmploymentTypeResource extends BaseEmploymentTypeResource
{
    protected static ?string $model = EmploymentType::class;

    protected static ?int $navigationSort = 2;

    protected static ?string $cluster = Configurations::class;

    public static function getNavigationGroup(): string
    {
        return __('recruitments::filament/clusters/configurations/resources/employment-type.navigation.group');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmploymentTypes::route('/'),
        ];
    }
}
