<?php

namespace Systems365\Fleet\Policies;

use Illuminate\Database\Eloquent\Model;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Fleet\Services\VehicleBookingService;
use Systems365\Security\Models\User;

/**
 * Bookings change only through VehicleBookingService actions, so update and
 * delete are refused here. A person sees their own bookings; someone who may
 * decide on a booking, or who manages bookings, sees it too. The service
 * repeats every check (Gate::before lets a Super Admin skip this policy).
 */
class VehicleBookingPolicy extends FleetPolicy
{
    protected function subject(): string
    {
        return 'vehicle::booking';
    }

    public function view(User $user, Model $record): bool
    {
        if (! $record instanceof VehicleBooking || ! $this->allows($user, 'view')) {
            return false;
        }

        $service = app(VehicleBookingService::class);

        return (int) $record->requester_id === (int) $user->getKey()
            || $service->mayManage($user, (int) $record->company_id)
            || $service->mayDecide($user, $record);
    }

    public function update(User $user, Model $record): bool
    {
        return false;
    }

    public function delete(User $user, Model $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function approve(User $user, VehicleBooking $booking): bool
    {
        return app(VehicleBookingService::class)->mayDecide($user, $booking);
    }
}
