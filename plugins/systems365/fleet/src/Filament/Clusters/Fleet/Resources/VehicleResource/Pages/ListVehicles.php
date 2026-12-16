<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Gate;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Services\FleetImporter;
use Systems365\Fleet\Services\Imports\VehicleImport;
use Systems365\Maintenance\Models\Equipment;
use Systems365\PluginManager\Package;
use Systems365\Support\Filament\SpreadsheetImportAction;
use Systems365\Support\Services\CompanyContext;

class ListVehicles extends ListRecords
{
    protected static string $resource = VehicleResource::class;

    protected static string $lang = 'fleet::filament/clusters/fleet/resources/vehicle';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importMaintenanceEquipment')
                ->label(__(static::$lang.'.actions.import-maintenance-equipment.label'))
                ->icon('heroicon-o-arrow-down-tray')
                ->visible(fn (): bool => Package::isPluginInstalled('maintenance') && (auth()->user()?->can('create', Vehicle::class) ?? false))
                ->form([
                    Select::make('equipment_ids')
                        ->label(__(static::$lang.'.actions.import-maintenance-equipment.fields.equipment'))
                        ->options(fn (): array => Equipment::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->multiple()
                        ->searchable()
                        ->required(),
                ])
                ->action(function (array $data): void {
                    Gate::authorize('create', Vehicle::class);

                    $result = app(FleetImporter::class)->vehiclesFromMaintenanceEquipment($data['equipment_ids'] ?? []);

                    Notification::make()
                        ->success()
                        ->title(__(static::$lang.'.actions.import-maintenance-equipment.notification.title'))
                        ->body(__(static::$lang.'.actions.import-maintenance-equipment.notification.body', $result))
                        ->send();
                }),
            // WP-21: rows go to the current company; the importer repeats
            // every check, this only hides the button.
            SpreadsheetImportAction::make(
                'importVehicles',
                VehicleImport::class,
                'deka-vehicles-template',
                fn (): bool          => auth()->user()?->can('create', Vehicle::class) ?? false,
                fn (): VehicleImport => new VehicleImport(app(CompanyContext::class)->currentId()),
            ),
            CreateAction::make()
                ->icon('heroicon-o-plus-circle'),
        ];
    }
}
