<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Fleet\Enums\BookingState;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource;
use Systems365\Fleet\Services\VehicleBookingService;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;

/**
 * My bookings and Bookings to review (Fleet plan B3). The rows come from
 * VehicleBookingResource::getEloquentQuery(), which already limits them to
 * the person's own bookings and the companies where they may review.
 */
class ListVehicleBookings extends ListRecords
{
    protected static string $resource = VehicleBookingResource::class;

    protected static string $lang = 'fleet::bookings';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('calendar')
                ->label(__(static::$lang.'.calendar.title'))
                ->icon('heroicon-o-calendar-days')
                ->color('gray')
                ->url(VehicleBookingResource::getUrl('calendar')),
            CreateAction::make()
                ->label(__(static::$lang.'.create.title'))
                ->icon('heroicon-o-plus-circle'),
        ];
    }

    public function getTabs(): array
    {
        $userId = (int) auth()->id();

        $tabs = [
            'mine' => Tab::make(__(static::$lang.'.tabs.mine'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('requester_id', $userId)),
        ];

        if ($this->mayReview()) {
            $tabs['review'] = Tab::make(__(static::$lang.'.tabs.review'))
                ->badge(fn (): int => VehicleBookingResource::getEloquentQuery()
                    ->where('state', BookingState::REQUESTED)
                    ->where('requester_id', '!=', $userId)
                    ->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where('state', BookingState::REQUESTED)
                    ->where('requester_id', '!=', $userId));
            $tabs['all'] = Tab::make(__(static::$lang.'.tabs.all'));
        }

        return $tabs;
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return $this->mayReview() ? 'review' : 'mine';
    }

    protected function mayReview(): bool
    {
        $user = auth()->user();
        $companyId = app(CompanyContext::class)->currentId();

        return $user instanceof User && $companyId !== null
            && app(VehicleBookingService::class)->mayReview($user, (int) $companyId);
    }
}
