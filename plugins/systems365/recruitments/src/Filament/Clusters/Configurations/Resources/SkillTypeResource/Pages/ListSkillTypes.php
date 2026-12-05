<?php

namespace Systems365\Recruitment\Filament\Clusters\Configurations\Resources\SkillTypeResource\Pages;

use Systems365\Employee\Filament\Clusters\Configurations\Resources\SkillTypeResource\Pages\ListSkillTypes as ListSkillTypesBase;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\SkillTypeResource;

class ListSkillTypes extends ListSkillTypesBase
{
    protected static string $resource = SkillTypeResource::class;
}
