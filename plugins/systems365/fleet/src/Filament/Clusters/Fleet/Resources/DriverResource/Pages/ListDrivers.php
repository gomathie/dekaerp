<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\DriverResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Gate;
use Systems365\Employee\Models\Employee;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\DriverResource;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Services\FleetImporter;
use Systems365\Fleet\Services\Imports\DriverImport;
use Systems365\Support\Filament\SpreadsheetImportAction;
use Systems365\Support\Services\CompanyContext;

class ListDrivers extends ListRecords
{
    protected static string $resource = DriverResource::class;

    protected static string $lang = 'fleet::filament/clusters/fleet/resources/driver';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('addDriversFromEmployees')
                ->label(__(static::$lang.'.actions.add-drivers-from-employees.label'))
                ->icon('heroicon-o-user-plus')
                ->visible(fn (): bool => auth()->user()?->can('create', Driver::class) ?? false)
                ->form([
                    Select::make('employee_ids')
                        ->label(__(static::$lang.'.actions.add-drivers-from-employees.fields.employees'))
                        ->options(fn (): array => Employee::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->multiple()
                        ->searchable()
                        ->required(),
                ])
                ->action(function (array $data): void {
                    Gate::authorize('create', Driver::class);

                    $result = app(FleetImporter::class)->driversFromEmployees($data['employee_ids'] ?? []);

                    Notification::make()
                        ->success()
                        ->title(__(static::$lang.'.actions.add-drivers-from-employees.notification.title'))
                        ->body(__(static::$lang.'.actions.add-drivers-from-employees.notification.body', $result))
                        ->send();
                }),
            // WP-21: rows go to the current company; the importer repeats
            // every check, this only hides the button.
            SpreadsheetImportAction::make(
                'importDrivers',
                DriverImport::class,
                'deka-drivers-template',
                fn (): bool         => auth()->user()?->can('create', Driver::class) ?? false,
                fn (): DriverImport => new DriverImport(app(CompanyContext::class)->currentId()),
            ),
            CreateAction::make()
                ->icon('heroicon-o-plus-circle'),
        ];
    }
}
