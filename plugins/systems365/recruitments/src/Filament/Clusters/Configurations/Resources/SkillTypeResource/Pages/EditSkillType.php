<?php

namespace Systems365\Recruitment\Filament\Clusters\Configurations\Resources\SkillTypeResource\Pages;

use Systems365\Employee\Filament\Clusters\Configurations\Resources\SkillTypeResource\Pages\EditSkillType as EditSkillTypeBase;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\SkillTypeResource;

class EditSkillType extends EditSkillTypeBase
{
    protected static string $resource = SkillTypeResource::class;
}
