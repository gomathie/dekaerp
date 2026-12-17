<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource\Pages;

use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Enums\BookingState;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource;
use Systems365\Fleet\Services\VehicleBookingService;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;

/**
 * "Book a vehicle" (Fleet plan B3). The request is written only by
 * VehicleBookingService::request(): it takes the company from the vehicle,
 * repeats membership, module and permission checks, and refuses a clash.
 */
class CreateVehicleBooking extends CreateRecord
{
    protected static string $resource = VehicleBookingResource::class;

    protected static bool $canCreateAnother = false;

    public function getTitle(): string
    {
        return __('fleet::bookings.create.title');
    }

    /**
     * "Book this vehicle" on a vehicle page passes its id; it only preselects,
     * the service decides whether it may be booked.
     */
    protected function afterFill(): void
    {
        $vehicleId = (int) request()->query('vehicle');

        if ($vehicleId > 0) {
            $this->data['vehicle_id'] = $vehicleId;
        }
    }

    protected function handleRecordCreation(array $data): Model
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        try {
            return app(VehicleBookingService::class)->request($user, [
                ...$data,
                // Used only when no vehicle is named; with a vehicle the
                // service takes the vehicle's company.
                'company_id' => app(CompanyContext::class)->currentId(),
            ]);
        } catch (ValidationException $exception) {
            // Field names are the form's own, so most errors land on a field;
            // a refusal about the vehicle also shows as a notice.
            Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

            throw ValidationException::withMessages(collect($exception->errors())
                ->mapWithKeys(fn (array $messages, string $field): array => ['data.'.$field => $messages])
                ->all());
        }
    }

    protected function getCreatedNotification(): ?Notification
    {
        $approved = $this->getRecord()->state === BookingState::APPROVED;

        return Notification::make()
            ->success()
            ->title(__($approved ? 'fleet::bookings.create.approved' : 'fleet::bookings.create.sent'));
    }

    /**
     * U149: back on My bookings, where the new request is listed. A reviewer
     * otherwise lands on To review, which never shows their own request, and
     * the list looked empty.
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index', ['tab' => 'mine']);
    }
}
