<?php

namespace Systems365\Fleet\Filament\Widgets;

use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Enums\BookingState;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Fleet\Services\VehicleBookingService;
use Systems365\FullCalendar\Filament\Actions\ViewAction;
use Systems365\FullCalendar\Filament\Widgets\FullCalendarWidget;
use Systems365\Security\Models\User;

/**
 * Vehicle bookings on a calendar (Fleet plan B5).
 *
 * The base widget offers Edit and Delete and opens an edit form on drag,
 * resize and date select; any of those would save a booking directly and
 * skip VehicleBookingService (and each is a public Livewire method a
 * browser can call). Edit, Delete and select are switched off here; drag
 * and resize call VehicleBookingService::reschedule() and nothing else. Bookings are read
 * through VehicleBookingResource::getEloquentQuery(), the one rule for who
 * sees which booking, so an event id sent from the browser opens only a
 * booking that person may see.
 */
class BookingCalendarWidget extends FullCalendarWidget
{
    public Model|string|null $model = VehicleBooking::class;

    protected static string $lang = 'fleet::bookings';

    public static function canView(): bool
    {
        return VehicleBookingResource::canViewAny();
    }

    public function getHeading(): string|Htmlable|null
    {
        return __(static::$lang.'.calendar.title');
    }

    public function config(): array
    {
        return [
            'initialView'      => 'timeGridWeek',
            'headerToolbar'    => [
                'left'   => 'prev,next today',
                'center' => 'title',
                'right'  => 'dayGridMonth,timeGridWeek,listWeek',
            ],
            'height'           => 'auto',
            'firstDay'         => 1,
            'eventDisplay'     => 'block',
            'editable'         => $this->mayMove(),
            'selectable'       => false,
        ];
    }

    protected function getEloquentQuery(): Builder
    {
        return VehicleBookingResource::getEloquentQuery();
    }

    protected function headerActions(): array
    {
        return [];
    }

    protected function modalActions(): array
    {
        return [];
    }

    protected function viewAction(): Action
    {
        return ViewAction::make()
            ->modalHeading(fn (): ?string => $this->record?->vehicle?->registration_no)
            ->schema([
                TextEntry::make('requester.name')->label(__(static::$lang.'.table.requester')),
                TextEntry::make('starts_at')->label(__(static::$lang.'.table.starts-at'))->dateTime(),
                TextEntry::make('ends_at')->label(__(static::$lang.'.table.ends-at'))->dateTime(),
                TextEntry::make('purpose')->label(__(static::$lang.'.table.purpose'))->badge(),
                TextEntry::make('state')->label(__(static::$lang.'.table.state'))->badge(),
            ]);
    }

    /**
     * A drag or resize moves the booking only through
     * VehicleBookingService::reschedule(), which checks who may move it and
     * the clash again. Returning true tells the calendar to put the event
     * back.
     */
    public function onEventDrop(array $event, array $oldEvent, array $relatedEvents, array $delta, ?array $oldResource, ?array $newResource): bool
    {
        return ! $this->moveBooking($event);
    }

    public function onEventResize(array $event, array $oldEvent, array $relatedEvents, array $startDelta, array $endDelta): bool
    {
        return ! $this->moveBooking($event);
    }

    protected function moveBooking(array $event): bool
    {
        $user = auth()->user();
        // Through the resource's query: an id from the browser is a pointer only.
        $booking = $this->getEloquentQuery()->find($event['id'] ?? 0);

        if (! $user instanceof User || ! $booking instanceof VehicleBooking) {
            return false;
        }

        try {
            app(VehicleBookingService::class)->reschedule($booking, $user, $event['start'] ?? null, $event['end'] ?? null);
        } catch (ValidationException $exception) {
            Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

            return false;
        }

        Notification::make()->success()->title(__(static::$lang.'.calendar.moved'))->send();

        return true;
    }

    /**
     * Dragging is offered only to someone who may move bookings in the
     * current company; the service decides again on every move.
     */
    protected function mayMove(): bool
    {
        $user = auth()->user();
        $companyId = current_company_id();

        return $user instanceof User && $companyId
            && app(VehicleBookingService::class)->mayManage($user, (int) $companyId);
    }

    public function onDateSelect(string $start, ?string $end, bool $allDay, ?array $view, ?array $resource): void
    {
        //
    }

    public function fetchEvents(array $fetchInfo): array
    {
        $companyId = current_company_id();

        if (! $companyId) {
            return [];
        }

        return $this->getEloquentQuery()
            ->where('company_id', $companyId)
            ->whereIn('state', [
                BookingState::REQUESTED->value,
                BookingState::APPROVED->value,
                BookingState::IN_USE->value,
                BookingState::RETURNED->value,
            ])
            ->where('starts_at', '<', $fetchInfo['end'])
            ->where('ends_at', '>', $fetchInfo['start'])
            ->get()
            ->map(fn (VehicleBooking $booking): array => [
                'id'              => $booking->getKey(),
                // Plain text: FullCalendar sets titles as text, not HTML.
                'title'           => trim(($booking->vehicle?->registration_no ?? '—').' · '.($booking->requester?->name ?? '')),
                'start'           => $booking->starts_at->toIso8601String(),
                'end'             => $booking->ends_at->toIso8601String(),
                'allDay'          => false,
                'backgroundColor' => static::colour($booking->state),
                'borderColor'     => static::colour($booking->state),
                'textColor'       => '#ffffff',
            ])
            ->all();
    }

    protected static function colour(BookingState $state): string
    {
        return match ($state) {
            BookingState::REQUESTED => '#D97706',
            BookingState::APPROVED  => '#2563EB',
            BookingState::IN_USE    => '#7C3AED',
            default                 => '#059669',
        };
    }
}
