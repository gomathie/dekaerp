<?php

namespace Systems365\Employee\Filament\Resources\EmployeeResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Systems365\Employee\Traits\Resources\Employee\EmployeeResumeRelation;

class ResumeRelationManager extends RelationManager
{
    use EmployeeResumeRelation;

    protected static string $relationship = 'resumes';

    protected static ?string $title = 'Resumes';
}
