<?php

namespace Systems365\Project\Filament\Resources;

use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\RelationManagers\RelationGroup;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Systems365\Field\Filament\Traits\HasCustomFields;
use Systems365\Project\Filament\Resources\TaskResource\Pages\CreateTask;
use Systems365\Project\Filament\Resources\TaskResource\Pages\EditTask;
use Systems365\Project\Filament\Resources\TaskResource\Pages\ListTasks;
use Systems365\Project\Filament\Resources\TaskResource\Pages\ManageSubTasks;
use Systems365\Project\Filament\Resources\TaskResource\Pages\ManageTimesheets;
use Systems365\Project\Filament\Resources\TaskResource\Pages\ViewTask;
use Systems365\Project\Filament\Resources\TaskResource\RelationManagers\SubTasksRelationManager;
use Systems365\Project\Filament\Resources\TaskResource\RelationManagers\TimesheetsRelationManager;
use Systems365\Project\Filament\Resources\TaskResource\Schemas\TaskForm;
use Systems365\Project\Filament\Resources\TaskResource\Schemas\TaskInfolist;
use Systems365\Project\Filament\Resources\TaskResource\Tables\TasksTable;
use Systems365\Project\Models\Task;
use Systems365\Project\Models\TaskStage;
use Systems365\Project\Settings\TaskSettings;
use Systems365\Project\Settings\TimeSettings;
use Systems365\Support\Enums\NavigationGroup;

class TaskResource extends Resource
{
    use HasCustomFields;

    protected static ?string $model = Task::class;

    protected static ?string $slug = 'project/tasks';

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationLabel(): string
    {
        return __('projects::filament/resources/task.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Project;
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'project.name', 'partner.name', 'milestone.name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            __('projects::filament/resources/task.global-search.project')   => $record->project?->name ?? '—',
            __('projects::filament/resources/task.global-search.customer')  => $record->partner?->name ?? '—',
            __('projects::filament/resources/task.global-search.milestone') => $record->milestone?->name ?? '—',
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return TaskForm::configure($schema);
    }

    public static function getDefaultStageId($projectId): ?int
    {
        if (! $projectId) {
            return null;
        }

        return TaskStage::query()
            ->where('project_id', $projectId)
            ->orderBy('sort')
            ->first()?->id;
    }

    public static function table(Table $table): Table
    {
        return TasksTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TaskInfolist::configure($schema);
    }

    public static function getTimeSettings(): TimeSettings
    {
        return settings(TimeSettings::class);
    }

    public static function getTaskSettings(): TaskSettings
    {
        return settings(TaskSettings::class);
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            ViewTask::class,
            EditTask::class,
            ManageTimesheets::class,
            ManageSubTasks::class,
        ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationGroup::make('Timesheets', [
                TimesheetsRelationManager::class,
            ])
                ->icon('heroicon-o-clock'),

            RelationGroup::make('Sub Tasks', [
                SubTasksRelationManager::class,
            ])
                ->icon('heroicon-o-clipboard-document-list'),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'      => ListTasks::route('/'),
            'create'     => CreateTask::route('/create'),
            'edit'       => EditTask::route('/{record}/edit'),
            'view'       => ViewTask::route('/{record}'),
            'timesheets' => ManageTimesheets::route('/{record}/timesheets'),
            'sub-tasks'  => ManageSubTasks::route('/{record}/sub-tasks'),
        ];
    }
}
