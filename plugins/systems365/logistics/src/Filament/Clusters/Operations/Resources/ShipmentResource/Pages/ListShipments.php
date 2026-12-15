<?php

namespace Systems365\Logistics\Filament\Clusters\Operations\Resources\ShipmentResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;
use Systems365\Logistics\Exceptions\DeliveryLinkRefused;
use Systems365\Logistics\Filament\Clusters\Operations\Resources\ShipmentResource;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Services\Imports\OpeningShipmentImport;
use Systems365\Logistics\Services\ShipmentFromDelivery;
use Systems365\Logistics\Support\InventoryLink;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\Support\Filament\SpreadsheetImportAction;
use Systems365\Support\Services\CompanyContext;

class ListShipments extends ListRecords
{
    protected static string $resource = ShipmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // WP-21 / D13: jobs running at cutover, into the current company.
            // OpeningShipmentImport repeats every check; this only hides it.
            SpreadsheetImportAction::make(
                'importOpeningShipments',
                OpeningShipmentImport::class,
                'deka-opening-shipments-template',
                fn (): bool                  => auth()->user()?->can('createOpening', Shipment::class) ?? false,
                fn (): OpeningShipmentImport => new OpeningShipmentImport(app(CompanyContext::class)->currentId()),
            ),
            CreateAction::make()
                ->icon('heroicon-o-plus-circle'),

            // WP-17 (G4): the Logistics side gets the picker, so Inventory's
            // own screens stay untouched. ShipmentFromDelivery checks every
            // rule again for the id that comes back.
            Action::make('fromDelivery')
                ->label(__('logistics::inventory-link.actions.from-delivery.label'))
                ->icon('heroicon-o-archive-box-arrow-down')
                ->color('gray')
                ->visible(fn (): bool => (Auth::user()?->can('create', Shipment::class) ?? false)
                    && InventoryLink::availableForCurrent())
                ->schema([
                    Select::make('operation_id')
                        ->label(__('logistics::inventory-link.fields.delivery'))
                        ->options(fn (): array => InventoryLink::deliveryOptions($this->companyIds()))
                        ->searchable()
                        ->required(),
                ])
                ->action(function (array $data): void {
                    try {
                        $shipment = app(ShipmentFromDelivery::class)->create((int) $data['operation_id']);
                    } catch (DeliveryLinkRefused $e) {
                        Notification::make()->warning()->title(__('logistics::inventory-link.refused'))->body($e->getMessage())->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title(__('logistics::inventory-link.actions.from-delivery.notification'))
                        ->send();

                    $this->redirect(ShipmentResource::getUrl('view', ['record' => $shipment]));
                }),
        ];
    }

    /**
     * The active companies that have Logistics switched on.
     *
     * @return array<int, int>
     */
    protected function companyIds(): array
    {
        return array_values(array_intersect(
            array_map('intval', app(CompanyContext::class)->activeIds()),
            LogisticsAccess::enabledCompanyIds(),
        ));
    }
}
