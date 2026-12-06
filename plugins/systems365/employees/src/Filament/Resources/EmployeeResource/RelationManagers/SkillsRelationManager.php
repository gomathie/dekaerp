<?php

namespace Systems365\Employee\Filament\Resources\EmployeeResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Systems365\Employee\Traits\Resources\Employee\EmployeeSkillRelation;

class SkillsRelationManager extends RelationManager
{
    use EmployeeSkillRelation;

    protected static string $relationship = 'skills';

    protected static ?string $title = 'Skills';
}
