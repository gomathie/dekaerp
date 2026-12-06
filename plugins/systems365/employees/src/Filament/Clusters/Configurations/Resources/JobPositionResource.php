<?php

namespace Systems365\Employee\Filament\Clusters\Configurations\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\Employee\Filament\Clusters\Configurations;
use Systems365\Employee\Filament\Clusters\Configurations\Resources\JobPositionResource\Pages\CreateJobPosition;
use Systems365\Employee\Filament\Clusters\Configurations\Resources\JobPositionResource\Pages\EditJobPosition;
use Systems365\Employee\Filament\Clusters\Configurations\Resources\JobPositionResource\Pages\ListJobPositions;
use Systems365\Employee\Filament\Clusters\Configurations\Resources\JobPositionResource\Pages\ViewJobPosition;
use Systems365\Employee\Filament\Clusters\Configurations\Resources\JobPositionResource\Schemas\JobPositionForm;
use Systems365\Employee\Filament\Clusters\Configurations\Resources\JobPositionResource\Schemas\JobPositionInfolist;
use Systems365\Employee\Filament\Clusters\Configurations\Resources\JobPositionResource\Tables\JobPositionsTable;
use Systems365\Employee\Models\EmployeeJobPosition;

class JobPositionResource extends Resource
{
    protected static ?string $model = EmployeeJobPosition::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-briefcase';

    protected static ?string $cluster = Configurations::class;

    public static function getModelLabel(): string
    {
        return __('employees::filament/clusters/configurations/resources/job-position.title');
    }

    public static function getNavigationGroup(): string
    {
        return __('employees::filament/clusters/configurations/resources/job-position.navigation.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('employees::filament/clusters/configurations/resources/job-position.navigation.title');
    }

    public static function form(Schema $schema): Schema
    {
        return JobPositionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return JobPositionsTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return JobPositionInfolist::configure($schema);
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListJobPositions::route('/'),
            'create' => CreateJobPosition::route('/create'),
            'view'   => ViewJobPosition::route('/{record}'),
            'edit'   => EditJobPosition::route('/{record}/edit'),
        ];
    }
}
