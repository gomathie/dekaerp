<?php

namespace Systems365\Recruitment\Filament\Clusters\Applications\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\Recruitment\Filament\Clusters\Applications;
use Systems365\Recruitment\Filament\Clusters\Applications\Resources\JobByPositionResource\Pages\ListJobByPositions;
use Systems365\Recruitment\Filament\Clusters\Applications\Resources\JobByPositionResource\Schemas\JobByPositionForm;
use Systems365\Recruitment\Filament\Clusters\Applications\Resources\JobByPositionResource\Schemas\JobByPositionInfolist;
use Systems365\Recruitment\Filament\Clusters\Applications\Resources\JobByPositionResource\Tables\JobByPositionsTable;
use Systems365\Recruitment\Models\JobByPosition;

class JobByPositionResource extends Resource
{
    protected static ?string $model = JobByPosition::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-briefcase';

    protected static ?string $cluster = Applications::class;

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('recruitments::filament/clusters/applications/resources/job-by-application.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('recruitments::filament/clusters/applications/resources/job-by-application.navigation.title');
    }

    public static function form(Schema $schema): Schema
    {
        return JobByPositionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return JobByPositionsTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return JobByPositionInfolist::configure($schema);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJobByPositions::route('/'),
        ];
    }
}
