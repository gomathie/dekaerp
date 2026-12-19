<?php

namespace Systems365\Fleet\Support;

use Illuminate\Database\Eloquent\Builder;
use Systems365\Fleet\Enums\BookingState;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Fleet\Services\VehicleBookingService;
use Systems365\Security\Models\User;
use Systems365\Support\Contracts\ApprovalType;

/**
 * Vehicle bookings in the app's approvals. Who decides, the clash check and
 * "nobody approves their own" stay in VehicleBookingService.
 */
class BookingApprovals implements ApprovalType
{
    public function __construct(protected VehicleBookingService $bookings) {}

    public function waiting(User $user, int $companyId): array
    {
        return $this->query($companyId)
            ->where('state', BookingState::REQUESTED)
            ->orderBy('created_at')
            ->limit(100)
            ->get()
            ->filter(fn (VehicleBooking $booking): bool => $this->bookings->mayDecide($user, $booking))
            ->map(fn (VehicleBooking $booking): array => $this->present($booking))
            ->values()
            ->all();
    }

    public function item(User $user, int $companyId, int $id): ?array
    {
        $booking = $this->query($companyId)->find($id);

        // Someone else's approver sees nothing, not a refusal naming it.
        return $booking && $this->bookings->mayDecide($user, $booking) ? $this->present($booking) : null;
    }

    public function approve(User $user, int $companyId, int $id): void
    {
        $this->bookings->approve($this->query($companyId)->findOrFail($id), $user);
    }

    public function refuse(User $user, int $companyId, int $id, string $reason): void
    {
        $this->bookings->refuse($this->query($companyId)->findOrFail($id), $user, $reason);
    }

    protected function query(int $companyId): Builder
    {
        return VehicleBooking::query()
            ->where('company_id', $companyId)
            ->with(['vehicle', 'vehicleType', 'requester']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function present(VehicleBooking $booking): array
    {
        $waiting = $booking->state === BookingState::REQUESTED;

        return [
            'id'           => $booking->getKey(),
            'title'        => $booking->vehicle?->name ?? $booking->vehicleType?->name ?? $booking->purpose?->getLabel(),
            'requested_by' => $booking->requester?->name,
            'requested_at' => $booking->created_at?->toIso8601String(),
            'summary'      => implode(' · ', array_filter([
                $booking->purpose?->getLabel(),
                $booking->destination,
                $booking->reason,
            ])),
            'starts_at'    => $booking->starts_at?->toIso8601String(),
            'ends_at'      => $booking->ends_at?->toIso8601String(),
            'state'        => match ($booking->state) {
                BookingState::REQUESTED => 'waiting',
                default                 => $booking->state->value,
            },
            // A request for "any van" needs a vehicle chosen first, which the
            // app does not offer: it can only be refused from there.
            'actions'      => match (true) {
                ! $waiting                    => [],
                $booking->vehicle_id === null => ['refuse'],
                default                       => ['approve', 'refuse'],
            },
        ];
    }
}
