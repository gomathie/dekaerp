<?php

namespace Systems365\Recruitment\Filament\Clusters\Configurations\Resources;

use Systems365\Employee\Filament\Clusters\Configurations\Resources\SkillTypeResource as BaseSkillTypeResource;
use Systems365\Recruitment\Filament\Clusters\Configurations;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\SkillTypeResource\Pages\EditSkillType;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\SkillTypeResource\Pages\ListSkillTypes;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\SkillTypeResource\Pages\ViewSkillType;
use Systems365\Recruitment\Models\SkillType;

class SkillTypeResource extends BaseSkillTypeResource
{
    protected static ?string $model = SkillType::class;

    protected static ?string $cluster = Configurations::class;

    public static function getNavigationGroup(): string
    {
        return __('recruitments::filament/clusters/configurations/resources/skill-type.navigation.group');
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListSkillTypes::route('/'),
            'view'   => ViewSkillType::route('/{record}'),
            'edit'   => EditSkillType::route('/{record}/edit'),
        ];
    }
}
