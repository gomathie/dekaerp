<?php

namespace Systems365\Recruitment\Filament\Clusters\Applications\Resources\CandidateResource\Pages;

use Filament\Resources\Pages\ManageRelatedRecords;
use Systems365\Recruitment\Filament\Clusters\Applications\Resources\CandidateResource;
use Systems365\Recruitment\Traits\CandidateSkillRelation;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ManageSkill extends ManageRelatedRecords
{
    use CandidateSkillRelation, HasRecordNavigationTabs;

    protected static string $resource = CandidateResource::class;

    protected static string $relationship = 'skills';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bolt';

    public static function getNavigationLabel(): string
    {
        return __('employees::filament/resources/employee/pages/manage-skill.navigation.title');
    }
}
