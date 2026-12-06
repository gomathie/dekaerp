<?php

namespace Systems365\Maintenance\Filament\Clusters\Maintenance\Resources;

use BackedEnum;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\Field\Filament\Traits\HasCustomFields;
use Systems365\Maintenance\Enums\MaintenanceRequestType;
use Systems365\Maintenance\Filament\Clusters\Maintenance;
use Systems365\Maintenance\Filament\Clusters\Maintenance\Resources\MaintenanceRequestResource\Pages\CreateMaintenanceRequest;
use Systems365\Maintenance\Filament\Clusters\Maintenance\Resources\MaintenanceRequestResource\Pages\EditMaintenanceRequest;
use Systems365\Maintenance\Filament\Clusters\Maintenance\Resources\MaintenanceRequestResource\Pages\ListMaintenanceRequests;
use Systems365\Maintenance\Filament\Clusters\Maintenance\Resources\MaintenanceRequestResource\Pages\ViewMaintenanceRequest;
use Systems365\Maintenance\Filament\Clusters\Maintenance\Resources\MaintenanceRequestResource\Schemas\MaintenanceRequestForm;
use Systems365\Maintenance\Filament\Clusters\Maintenance\Resources\MaintenanceRequestResource\Schemas\MaintenanceRequestInfolist;
use Systems365\Maintenance\Filament\Clusters\Maintenance\Resources\MaintenanceRequestResource\Tables\MaintenanceRequestsTable;
use Systems365\Maintenance\Models\MaintenanceRequest;

class MaintenanceRequestResource extends Resource
{
    use HasCustomFields;

    protected static ?string $model = MaintenanceRequest::class;

    protected static ?string $cluster = Maintenance::class;

    protected static ?string $slug = 'requests';

    protected static ?int $navigationSort = 0;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('maintenance::models/maintenance-request.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('maintenance::filament/clusters/maintenance/resources/maintenance-request.navigation.title');
    }

    public static function form(Schema $schema): Schema
    {
        return MaintenanceRequestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MaintenanceRequestsTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MaintenanceRequestInfolist::configure($schema);
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListMaintenanceRequests::route('/'),
            'create' => CreateMaintenanceRequest::route('/create'),
            'view'   => ViewMaintenanceRequest::route('/{record}'),
            'edit'   => EditMaintenanceRequest::route('/{record}/edit'),
        ];
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            ViewMaintenanceRequest::class,
            EditMaintenanceRequest::class,
        ]);
    }

    public static function isPreventiveMaintenanceType(mixed $state): bool
    {
        return $state === MaintenanceRequestType::PREVENTIVE
            || $state === MaintenanceRequestType::PREVENTIVE->value;
    }
}
