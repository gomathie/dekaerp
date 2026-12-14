<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\Page;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource;
use Systems365\Fleet\Filament\Widgets\BookingCalendarWidget;

/**
 * The bookings calendar (Fleet plan B5). A page of the bookings resource, so
 * it opens for exactly those who may open the bookings list, with no page
 * permission of its own to forget to grant.
 */
class BookingCalendar extends Page
{
    protected static string $resource = VehicleBookingResource::class;

    public function getTitle(): string
    {
        return __('fleet::bookings.calendar.title');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('list')
                ->label(__('fleet::bookings.calendar.list'))
                ->icon('heroicon-o-list-bullet')
                ->color('gray')
                ->url(VehicleBookingResource::getUrl('index')),
            Action::make('book')
                ->label(__('fleet::bookings.create.title'))
                ->icon('heroicon-o-plus')
                ->visible(fn (): bool => VehicleBookingResource::canCreate())
                ->url(VehicleBookingResource::getUrl('create')),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            BookingCalendarWidget::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }
}
