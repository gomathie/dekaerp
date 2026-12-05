<?php

namespace Systems365\Project\Filament\Clusters\Configurations\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Field\Filament\Traits\HasCustomFields;
use Systems365\Project\Filament\Clusters\Configurations;
use Systems365\Project\Filament\Clusters\Configurations\Resources\MilestoneResource\Pages;
use Systems365\Project\Filament\Clusters\Configurations\Resources\MilestoneResource\Schemas\MilestoneForm;
use Systems365\Project\Filament\Clusters\Configurations\Resources\MilestoneResource\Tables\MilestonesTable;
use Systems365\Project\Models\Milestone;
use Systems365\Project\Settings\TaskSettings;

class MilestoneResource extends Resource
{
    use HasCustomFields;

    protected static ?string $model = Milestone::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-flag';

    protected static ?int $navigationSort = 3;

    protected static ?string $cluster = Configurations::class;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereHas('project');
    }

    public static function getNavigationLabel(): string
    {
        return __('projects::filament/clusters/configurations/resources/milestone.navigation.title');
    }

    public static function isDiscovered(): bool
    {
        if (app()->runningInConsole()) {
            return true;
        }

        return settings(TaskSettings::class)->enable_milestones;
    }

    public static function form(Schema $schema): Schema
    {
        return MilestoneForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MilestonesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageMilestones::route('/'),
        ];
    }
}
