<?php

namespace Systems365\Fleet\Services;

use Carbon\CarbonInterface;
use Filament\Notifications\Notification;
use finfo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Systems365\Employee\Models\Employee;
use Systems365\Fleet\Enums\BookingPurpose;
use Systems365\Fleet\Enums\BookingState;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource;
use Systems365\Fleet\Mail\BookingNoticeMail;
use Systems365\Fleet\Models\CompanySetting;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Fleet\Models\VehicleType;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Maintenance\Enums\MaintenanceRequestType;
use Systems365\Maintenance\Models\Equipment;
use Systems365\Maintenance\Models\MaintenanceRequest;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\User;
use Systems365\Security\Services\PushNotifications;
use Systems365\Security\Services\TenantRoleResolver;
use Systems365\Support\Services\CompanyMailer;
use Systems365\Support\Services\CompanySms;
use Systems365\Support\Support\CompanyStorage;

/**
 * The only writer of vehicle bookings (Fleet plan §4, B2): request, approve,
 * refuse, cancel, pick-up and return (B4).
 *
 * Every check is made here, not only on the screens: the super-admin
 * Gate::before skips policies, and a Livewire call can name an action
 * directly. Ids from a form are pointers only; the company always comes from
 * the vehicle, or from the requester's own membership when only a type is
 * asked for.
 */
class VehicleBookingService
{
    public const PERMISSION_CREATE = 'create_fleet_vehicle::booking';

    public const PERMISSION_APPROVE = 'approve_fleet_vehicle::booking';

    public const PERMISSION_MANAGE = 'manage_fleet_vehicle::booking';

    /**
     * Stops a script filling the calendar (plan §4, Security).
     */
    public const MAX_REQUESTS_PER_HOUR = 20;

    protected const LANG = 'fleet::exceptions.booking';

    /**
     * Pick-up opens this long before the booked start (B4).
     */
    public const PICKUP_OPENS_MINUTES = 60;

    /** Pick-up and return photos (B5): folder, accepted types by content, limits. */
    public const PHOTO_DIRECTORY = 'fleet/bookings';

    public const PHOTO_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    public const PHOTO_MAX_KB = 8192;

    public const PHOTOS_PER_STAGE = 4;

    public function __construct(protected VehicleAvailability $availability) {}

    /**
     * @param  array{vehicle_id?: mixed, vehicle_type_id?: mixed, company_id?: mixed, starts_at?: mixed, ends_at?: mixed, purpose?: mixed, reason?: mixed, destination?: mixed, passengers?: mixed, needs_driver?: mixed}  $data
     */
    public function request(User $requester, array $data): VehicleBooking
    {
        $key = 'fleet-booking-request:'.$requester->getKey();

        if (RateLimiter::tooManyAttempts($key, self::MAX_REQUESTS_PER_HOUR)) {
            throw ValidationException::withMessages(['starts_at' => __(self::LANG.'.too-many')]);
        }

        $vehicle = filled($data['vehicle_id'] ?? null)
            ? Vehicle::withoutGlobalScopes()->whereNull('deleted_at')->find((int) $data['vehicle_id'])
            : null;

        if (filled($data['vehicle_id'] ?? null) && ! $vehicle) {
            throw ValidationException::withMessages(['vehicle_id' => __(self::LANG.'.vehicle-unknown')]);
        }

        // With a vehicle, the vehicle's company; with only a type, the
        // company named in the request, which must be one of the
        // requester's own (checked below like every other company).
        $companyId = $vehicle ? (int) $vehicle->company_id : (int) ($data['company_id'] ?? 0);

        $this->assertMayRequest($requester, $companyId);

        [$startsAt, $endsAt] = $this->period($data, $companyId);

        $purpose = $data['purpose'] ?? null;
        $purpose = $purpose instanceof BookingPurpose ? $purpose : BookingPurpose::tryFrom((string) $purpose);

        if (! $purpose) {
            throw ValidationException::withMessages(['purpose' => __(self::LANG.'.purpose-required')]);
        }

        $reason = trim((string) ($data['reason'] ?? ''));

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => __(self::LANG.'.reason-required')]);
        }

        $typeId = null;

        if ($vehicle) {
            $this->assertBookableVehicle($vehicle);
        } else {
            $typeId = (int) ($data['vehicle_type_id'] ?? 0);
            $type = VehicleType::withoutGlobalScopes()->whereKey($typeId)
                ->where(fn ($query) => $query->whereNull('company_id')->orWhere('company_id', $companyId))
                ->first();

            if (! $type) {
                throw ValidationException::withMessages(['vehicle_type_id' => __(self::LANG.'.vehicle-or-type')]);
            }
        }

        $needsDriver = (bool) ($data['needs_driver'] ?? false);
        $driverId = $needsDriver ? null : $this->assertMayDrive($requester, $companyId, $endsAt);

        $passengers = $data['passengers'] ?? null;
        $passengers = filled($passengers) ? max(0, min(99, (int) $passengers)) : null;

        RateLimiter::hit($key, 3600);

        $booking = DB::transaction(function () use ($requester, $companyId, $vehicle, $typeId, $startsAt, $endsAt, $purpose, $reason, $data, $passengers, $needsDriver, $driverId): VehicleBooking {
            if ($vehicle) {
                $this->lockVehicle($vehicle);
                $this->assertFree($vehicle, $startsAt, $endsAt);
            }

            $booking = new VehicleBooking([
                'vehicle_id'      => $vehicle?->getKey(),
                'vehicle_type_id' => $vehicle?->vehicle_type_id ?? $typeId,
                'employee_id'     => $this->employeeOf($requester, $companyId)?->getKey(),
                'starts_at'       => $startsAt,
                'ends_at'         => $endsAt,
                'purpose'         => $purpose,
                'reason'          => mb_substr($reason, 0, 2000),
                'destination'     => filled($data['destination'] ?? null) ? mb_substr(trim((string) $data['destination']), 0, 255) : null,
                'passengers'      => $passengers,
                'needs_driver'    => $needsDriver,
                'driver_id'       => $driverId,
            ]);
            $booking->forceFill([
                'company_id'   => $companyId,
                'requester_id' => $requester->getKey(),
                'creator_id'   => $requester->getKey(),
                'state'        => BookingState::REQUESTED,
            ])->save();

            // VB2: a company may approve short bookings of a named vehicle at
            // once. Only with a vehicle: a type still needs someone to choose.
            $autoHours = CompanySetting::forCompany($companyId)->booking_auto_approve_hours;

            if ($vehicle && $autoHours !== null && $startsAt->diffInMinutes($endsAt) <= $autoHours * 60) {
                $booking->forceFill([
                    'state'         => BookingState::APPROVED,
                    'decided_at'    => now(),
                    'decision_note' => null,
                ])->save();
            }

            return $booking;
        });

        DB::afterCommit(fn () => $booking->state === BookingState::APPROVED
            ? $this->tell($booking->requester, 'approved', $booking)
            : $this->approversFor($booking)->each(fn (User $approver) => $this->tell($approver, 'requested', $booking)));

        return $booking;
    }

    public function approve(VehicleBooking $booking, User $approver, ?int $vehicleId = null, ?string $note = null, ?int $driverId = null): VehicleBooking
    {
        $booking = $this->fresh($booking);

        if (! $this->mayDecide($approver, $booking)) {
            throw ValidationException::withMessages(['state' => __(self::LANG.'.not-approver')]);
        }

        $driver = $this->bookingDriver($booking, $driverId);

        $vehicleId ??= $booking->vehicle_id;
        $vehicle = $vehicleId
            ? Vehicle::withoutGlobalScopes()->whereNull('deleted_at')->where('company_id', $booking->company_id)->find($vehicleId)
            : null;

        if (! $vehicle) {
            throw ValidationException::withMessages(['vehicle_id' => __(self::LANG.'.choose-vehicle')]);
        }

        $this->assertBookableVehicle($vehicle);

        DB::transaction(function () use ($booking, $approver, $vehicle, $note, $driver): void {
            // The vehicle row first, then the booking: two approvals for the
            // same slot run one after the other, and the second finds the
            // first's booking and is refused, never both granted.
            $this->lockVehicle($vehicle);

            // The driver row too, for the same reason: one driver is never
            // granted to two overlapping bookings by approvals at once.
            $this->lockDriver($driver);

            $locked = VehicleBooking::withoutGlobalScopes()->whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->state !== BookingState::REQUESTED) {
                throw ValidationException::withMessages(['state' => __(self::LANG.'.already-decided')]);
            }

            $this->assertFree($vehicle, $locked->starts_at, $locked->ends_at, $locked->getKey());

            $this->assertDriverFree($driver, $locked);

            $locked->forceFill([
                'driver_id'       => $driver?->getKey() ?? $locked->driver_id,
                'vehicle_id'      => $vehicle->getKey(),
                'vehicle_type_id' => $vehicle->vehicle_type_id ?? $locked->vehicle_type_id,
                'state'           => BookingState::APPROVED,
                'decided_by'      => $approver->getKey(),
                'decided_at'      => now(),
                'decision_note'   => filled($note) ? mb_substr(trim($note), 0, 2000) : null,
                // VB4: recorded when the only approver approved their own.
                'self_approved'   => (int) $locked->requester_id === (int) $approver->getKey(),
            ])->save();
        });

        $booking->refresh();
        DB::afterCommit(function () use ($booking, $driver): void {
            $this->tell($booking->requester, 'approved', $booking);

            if ($driver) {
                $this->tellDriver($driver, $booking);
            }
        });

        return $booking;
    }

    /**
     * Name, change or clear the driver of a booking that needs one, before
     * the vehicle is picked up. The same checks as approve() (bookingDriver,
     * lockDriver, assertDriverFree), so a driver is never accepted here that
     * approval would refuse. Only someone who may decide on the booking;
     * the screens hide the button with the same rule. Refused once picked
     * up or finished: the person driving is then recorded by the handover,
     * and changing it afterwards would rewrite who had the vehicle.
     */
    public function assignDriver(VehicleBooking $booking, User $actor, ?int $driverId): VehicleBooking
    {
        $booking = $this->fresh($booking);

        if (! $this->mayDecide($actor, $booking)) {
            throw ValidationException::withMessages(['state' => __(self::LANG.'.not-approver')]);
        }

        if (! $booking->needs_driver) {
            throw ValidationException::withMessages(['driver_id' => __(self::LANG.'.driver-self-drive')]);
        }

        $driver = $this->bookingDriver($booking, $driverId);
        $previousId = $booking->driver_id;

        DB::transaction(function () use ($booking, $driver): void {
            $this->lockDriver($driver);

            $locked = VehicleBooking::withoutGlobalScopes()->whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if (! $this->mayChangeDriver($locked)) {
                throw ValidationException::withMessages(['state' => __(self::LANG.'.driver-change-closed')]);
            }

            $this->assertDriverFree($driver, $locked);

            $locked->forceFill(['driver_id' => $driver?->getKey()])->save();
        });

        $booking->refresh();

        // Only a newly named driver is told; the requester sees the name on
        // the booking, and a cleared or unchanged driver needs no message.
        if ($driver && (int) $driver->getKey() !== (int) $previousId) {
            DB::afterCommit(fn () => $this->tellDriver($driver, $booking));
        }

        return $booking;
    }

    /** A driver may be named or changed only while the booking waits or is approved and not picked up. */
    public function mayChangeDriver(VehicleBooking $booking): bool
    {
        return $booking->needs_driver
            && in_array($booking->state, [BookingState::REQUESTED, BookingState::APPROVED], true);
    }

    /** Lock the driver row so two decisions never grant one driver to overlapping bookings. */
    protected function lockDriver(?Driver $driver): void
    {
        if ($driver) {
            Driver::withoutGlobalScopes()->whereKey($driver->getKey())->lockForUpdate()->first();
        }
    }

    /** Refuse a driver already on another booking or trip in the locked booking's period. */
    protected function assertDriverFree(?Driver $driver, VehicleBooking $locked): void
    {
        if (! $driver) {
            return;
        }

        if ($this->availability->driverClashFor($driver, $locked->starts_at, $locked->ends_at, $locked->getKey())) {
            throw ValidationException::withMessages(['driver_id' => __(self::LANG.'.driver-busy', ['driver' => $driver->name])]);
        }
    }

    /**
     * The driver an approver sends on a booking. Optional, so a company that
     * keeps no driver records can still approve one that needs a driver; a
     * self-drive booking takes none, since the requester is its driver.
     * Any active driver record of the booking's own company qualifies, with
     * or without a login (user, 2026-12-23: a login is needed only for the
     * Logistics driver phone API). Read past the scopes; a foreign, unknown
     * or inactive id is refused, never dropped.
     */
    protected function bookingDriver(VehicleBooking $booking, ?int $driverId): ?Driver
    {
        if (! $driverId) {
            return null;
        }

        if (! $booking->needs_driver) {
            throw ValidationException::withMessages(['driver_id' => __(self::LANG.'.driver-self-drive')]);
        }

        $driver = Driver::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('company_id', $booking->company_id)
            ->where('is_active', true)
            ->find($driverId);

        if (! $driver) {
            throw ValidationException::withMessages(['driver_id' => __(self::LANG.'.driver-unknown')]);
        }

        return $driver;
    }

    /**
     * Active drivers of the company free for the booking's period, for the
     * approver's list. The same clash rule approve() applies.
     *
     * @return Collection<int, Driver>
     */
    public function freeDrivers(VehicleBooking $booking): Collection
    {
        return $this->freeDriversFor((int) $booking->company_id, $booking->starts_at, $booking->ends_at, $booking->getKey());
    }

    /**
     * Active drivers of the company with no overlapping booking or trip in
     * the period: the one free-driver query, behind the approve and
     * change-driver lists and the phone's drivers/free. The booking being
     * decided is left out of its own clash check.
     *
     * @return Collection<int, Driver>
     */
    public function freeDriversFor(int $companyId, CarbonInterface $from, CarbonInterface $until, ?int $ignoreBookingId = null): Collection
    {
        if ($companyId === 0 || $until->lessThanOrEqualTo($from)) {
            return collect();
        }

        return Driver::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->filter(fn (Driver $driver): bool => $this->availability->driverClashFor($driver, $from, $until, $ignoreBookingId) === null)
            ->values();
    }

    /**
     * Tell the driver when they can be reached: through their own login when
     * the driver record is linked to one, else by SMS to the record's phone
     * under the company's own provider rules. Otherwise nobody is told; the
     * approval never fails for it.
     */
    protected function tellDriver(Driver $driver, VehicleBooking $booking): void
    {
        $userId = $driver->employee_id
            ? Employee::withoutGlobalScopes()->whereKey($driver->employee_id)->value('user_id')
            : null;
        $user = $userId ? User::query()->find($userId) : null;

        if ($user instanceof User && $user->is_active) {
            $this->tell($user, 'driver-assigned', $booking);

            return;
        }

        $this->smsTo($booking, $driver->phone, (string) __('fleet::bookings.notices.driver-assigned.body', $this->noticeValues($booking)));
    }

    public function refuse(VehicleBooking $booking, User $approver, ?string $reason): VehicleBooking
    {
        $booking = $this->fresh($booking);

        if (! $this->mayDecide($approver, $booking)) {
            throw ValidationException::withMessages(['state' => __(self::LANG.'.not-approver')]);
        }

        if (blank($reason)) {
            throw ValidationException::withMessages(['decision_note' => __(self::LANG.'.refusal-reason')]);
        }

        $this->move($booking, [BookingState::REQUESTED], [
            'state'         => BookingState::REFUSED,
            'decided_by'    => $approver->getKey(),
            'decided_at'    => now(),
            'decision_note' => mb_substr(trim($reason), 0, 2000),
        ]);

        DB::afterCommit(fn () => $this->tell($booking->requester, 'refused', $booking));

        return $booking;
    }

    /**
     * The requester cancels their own booking before pick-up; someone who
     * may decide on it, or who manages bookings, cancels an approved one
     * and must say why (the requester is told).
     */
    public function cancel(VehicleBooking $booking, User $actor, ?string $reason = null): VehicleBooking
    {
        $booking = $this->fresh($booking);
        $isRequester = $this->isOwnBooking($actor, $booking);

        if (! $this->mayCancel($actor, $booking)) {
            throw ValidationException::withMessages(['state' => __(self::LANG.'.not-yours')]);
        }

        if (! $isRequester && blank($reason)) {
            throw ValidationException::withMessages(['decision_note' => __(self::LANG.'.cancel-reason')]);
        }

        $this->move($booking, [BookingState::REQUESTED, BookingState::APPROVED], [
            'state'         => BookingState::CANCELLED,
            'decision_note' => filled($reason) ? mb_substr(trim($reason), 0, 2000) : $booking->decision_note,
        ]);

        if (! $isRequester) {
            DB::afterCommit(fn () => $this->tell($booking->requester, 'cancelled', $booking));
        }

        return $booking;
    }

    /**
     * Move a booking in time (Fleet plan B5, calendar drag). Only someone who
     * manages bookings in that company, only while it is requested or
     * approved, and through the same period and clash rules as a new
     * booking, under the vehicle lock so a moved booking cannot land on one
     * approved at the same moment. The person who booked is told. Staff do
     * not move their own: they cancel and book again (an approved booking
     * moved by its requester would skip the approver).
     */
    public function reschedule(VehicleBooking $booking, User $actor, mixed $startsAt, mixed $endsAt): VehicleBooking
    {
        $booking = $this->fresh($booking);
        $companyId = (int) $booking->company_id;

        if (! $this->mayManage($actor, $companyId)) {
            throw ValidationException::withMessages(['state' => __(self::LANG.'.not-rescheduler')]);
        }

        [$from, $until] = $this->period(['starts_at' => $startsAt, 'ends_at' => $endsAt], $companyId);

        DB::transaction(function () use ($booking, $from, $until): void {
            $vehicle = $booking->vehicle_id
                ? Vehicle::withoutGlobalScopes()->whereKey($booking->vehicle_id)->first()
                : null;

            if ($vehicle) {
                $this->lockVehicle($vehicle);
            }

            $locked = VehicleBooking::withoutGlobalScopes()->whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->state, [BookingState::REQUESTED, BookingState::APPROVED], true)) {
                throw ValidationException::withMessages(['state' => __(self::LANG.'.already-decided')]);
            }

            if ($vehicle) {
                $this->assertFree($vehicle, $from, $until, $locked->getKey());
            }

            $locked->forceFill(['starts_at' => $from, 'ends_at' => $until])->save();
        });

        $booking->refresh();
        DB::afterCommit(fn () => $this->tell(User::query()->find($booking->requester_id), 'rescheduled', $booking));

        return $booking;
    }

    /**
     * Pick-up (Fleet plan B4): the person who booked, or someone who manages
     * bookings, records the odometer and fuel. Opens an hour before the
     * start, so a vehicle is never taken a day early.
     *
     * @param  array{odometer?: mixed, fuel?: mixed}  $data
     */
    public function checkOut(VehicleBooking $booking, User $actor, array $data): VehicleBooking
    {
        $booking = $this->fresh($booking);

        if (! $this->mayHandOver($actor, $booking)) {
            throw ValidationException::withMessages(['state' => __(self::LANG.'.not-handover')]);
        }

        if (now()->lessThan($booking->starts_at->copy()->subMinutes(self::PICKUP_OPENS_MINUTES))) {
            throw ValidationException::withMessages(['state' => __(self::LANG.'.too-early', ['minutes' => self::PICKUP_OPENS_MINUTES])]);
        }

        $odometer = $this->odometer($data['odometer'] ?? null);
        $fuel = $this->fuel($data['fuel'] ?? null);

        // A reading below the last return of this vehicle is a typing
        // error or a wound-back meter; either way the distance would lie.
        $lastReading = VehicleBooking::withoutGlobalScopes()
            ->where('vehicle_id', $booking->vehicle_id)
            ->whereKeyNot($booking->getKey())
            ->whereNotNull('odometer_in')
            ->max('odometer_in');

        if ($lastReading !== null && $odometer < (float) $lastReading) {
            throw ValidationException::withMessages(['odometer' => __(self::LANG.'.odometer-lower', ['km' => number_format((float) $lastReading, 1)])]);
        }

        $photos = $this->photos($data['photos'] ?? []);

        $this->move($booking, [BookingState::APPROVED], [
            'state'          => BookingState::IN_USE,
            'checked_out_at' => now(),
            'checked_out_by' => $actor->getKey(),
            'odometer_out'   => $odometer,
            'fuel_out'       => $fuel,
            'photos_out'     => $photos ?: null,
        ]);

        return $booking;
    }

    /**
     * Return (Fleet plan B4). Damage needs a note and, where the company has
     * Maintenance and the vehicle is linked to equipment, opens a corrective
     * request there (VB8); the fleet keepers are told either way.
     *
     * @param  array{odometer?: mixed, fuel?: mixed, damage?: mixed, note?: mixed}  $data
     */
    public function checkIn(VehicleBooking $booking, User $actor, array $data): VehicleBooking
    {
        $booking = $this->fresh($booking);

        if (! $this->mayHandOver($actor, $booking)) {
            throw ValidationException::withMessages(['state' => __(self::LANG.'.not-handover')]);
        }

        $odometer = $this->odometer($data['odometer'] ?? null);
        $fuel = $this->fuel($data['fuel'] ?? null);
        $damage = (bool) ($data['damage'] ?? false);
        $note = trim((string) ($data['note'] ?? ''));

        if ($booking->odometer_out !== null && $odometer < (float) $booking->odometer_out) {
            throw ValidationException::withMessages(['odometer' => __(self::LANG.'.odometer-below-out', ['km' => number_format((float) $booking->odometer_out, 1)])]);
        }

        if ($damage && $note === '') {
            throw ValidationException::withMessages(['note' => __(self::LANG.'.damage-note')]);
        }

        $photos = $this->photos($data['photos'] ?? []);

        DB::transaction(function () use ($booking, $actor, $odometer, $fuel, $damage, $note, $photos): void {
            $this->move($booking, [BookingState::IN_USE], [
                'state'           => BookingState::RETURNED,
                'checked_in_at'   => now(),
                'checked_in_by'   => $actor->getKey(),
                'odometer_in'     => $odometer,
                'fuel_in'         => $fuel,
                'damage_reported' => $damage,
                'return_note'     => $note !== '' ? mb_substr($note, 0, 2000) : null,
                'photos_in'       => $photos ?: null,
            ]);

            if ($damage) {
                $requestId = $this->openMaintenanceRequest($booking, $note);

                if ($requestId !== null) {
                    VehicleBooking::withoutGlobalScopes()->whereKey($booking->getKey())->update(['maintenance_request_id' => $requestId]);
                    $booking->refresh();
                }
            }
        });

        if ($damage) {
            DB::afterCommit(fn () => $this->keepers((int) $booking->company_id)
                ->each(fn (User $keeper) => $this->tell($keeper, 'damaged', $booking)));
        }

        return $booking;
    }

    /**
     * Who may record pick-up and return: the person who booked, or someone
     * who manages bookings in that company.
     */
    public function mayHandOver(User $user, VehicleBooking $booking): bool
    {
        return FleetAccess::enabledFor((int) $booking->company_id)
            && ($this->isOwnBooking($user, $booking) || $this->mayManage($user, (int) $booking->company_id));
    }

    /**
     * Whether markNoShows() or reportLateReturns() has a booking to look at
     * (see ScheduledWork).
     */
    public function hasFollowUps(): bool
    {
        return $this->startedBookings()->exists() || $this->lateBookings()->exists();
    }

    /**
     * Approved bookings past their start and not picked up.
     *
     * @return Builder<VehicleBooking>
     */
    protected function startedBookings(): Builder
    {
        return VehicleBooking::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('state', BookingState::APPROVED->value)
            ->where('starts_at', '<', now());
    }

    /**
     * Vehicles still out after their end, not reported yet.
     *
     * @return Builder<VehicleBooking>
     */
    protected function lateBookings(): Builder
    {
        return VehicleBooking::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('state', BookingState::IN_USE->value)
            ->where('ends_at', '<', now())
            ->whereNull('late_return_notified_at');
    }

    /**
     * VB6 (B5): an approved booking not picked up within the company's
     * no-show minutes of its start becomes a no-show, which frees the
     * vehicle; the person who booked is told.
     *
     * A conditional query update, not a model save: the scheduled run has
     * no user, and the update applies only while the booking is still
     * approved, so a pick-up at the same moment wins and nothing is marked
     * twice. Companies with Fleet switched off are left alone.
     */
    public function markNoShows(): int
    {
        $marked = 0;

        $this->startedBookings()
            ->orderBy('id')
            ->get()
            ->groupBy('company_id')
            ->each(function (Collection $bookings, int|string $companyId) use (&$marked): void {
                if (! FleetAccess::enabledFor((int) $companyId)) {
                    return;
                }

                $minutes = (int) (CompanySetting::forCompany((int) $companyId)->booking_no_show_minutes ?? 60);

                foreach ($bookings as $booking) {
                    if ($booking->starts_at->copy()->addMinutes($minutes)->isFuture()) {
                        continue;
                    }

                    $updated = VehicleBooking::withoutGlobalScopes()
                        ->whereKey($booking->getKey())
                        ->where('state', BookingState::APPROVED->value)
                        ->update(['state' => BookingState::NO_SHOW->value, 'updated_at' => now()]);

                    if ($updated === 1) {
                        $marked++;
                        $this->tell(User::query()->find($booking->requester_id), 'no-show', $booking);
                    }
                }
            });

        return $marked;
    }

    /**
     * B5: a vehicle still out after its booking ended. The driver and the
     * fleet keepers are told once (`late_return_notified_at`), because the
     * run repeats every 15 minutes; the booking stays in use until returned.
     */
    public function reportLateReturns(): int
    {
        $reported = 0;

        $this->lateBookings()
            ->orderBy('id')
            ->get()
            ->each(function (VehicleBooking $booking) use (&$reported): void {
                if (! FleetAccess::enabledFor((int) $booking->company_id)) {
                    return;
                }

                $updated = VehicleBooking::withoutGlobalScopes()
                    ->whereKey($booking->getKey())
                    ->whereNull('late_return_notified_at')
                    ->update(['late_return_notified_at' => now()]);

                if ($updated !== 1) {
                    return;
                }

                $reported++;
                $this->keepers((int) $booking->company_id)
                    ->push(User::query()->find($booking->requester_id))
                    ->filter()
                    ->unique(fn (User $user) => $user->getKey())
                    ->each(fn (User $user) => $this->tell($user, 'late', $booking));
            });

        return $reported;
    }

    /**
     * VB1: the requester's manager, when that person is an active member of
     * the company who may approve bookings; otherwise everyone in the
     * company who may. Read on the server at decision time, never from the
     * request.
     *
     * @return Collection<int, User>
     */
    public function approversFor(VehicleBooking $booking): Collection
    {
        $companyId = (int) $booking->company_id;
        $requester = User::query()->find($booking->requester_id);
        $managerUserId = $requester
            ? Employee::withoutGlobalScopes()->whereKey($this->employeeOf($requester, $companyId)?->parent_id)->value('user_id')
            : null;

        $manager = $managerUserId ? User::query()->find($managerUserId) : null;

        if ($manager && (int) $manager->getKey() !== (int) $booking->requester_id && $this->holdsApprove($manager, $companyId)) {
            return collect([$manager]);
        }

        return $this->members($companyId)
            ->filter(fn (User $user): bool => $this->holdsApprove($user, $companyId))
            ->values();
    }

    /**
     * Whether this person may approve or refuse this booking. VB4: never
     * their own, unless they may approve and nobody else in the company can.
     */
    public function mayDecide(User $user, VehicleBooking $booking): bool
    {
        $companyId = (int) $booking->company_id;

        if (! $this->isMember($user, $companyId) || ! FleetAccess::enabledFor($companyId)) {
            return false;
        }

        if ((int) $booking->requester_id === (int) $user->getKey()) {
            return $this->holdsApprove($user, $companyId)
                && $this->approversFor($booking)->reject(fn (User $other): bool => (int) $other->getKey() === (int) $user->getKey())->isEmpty();
        }

        return $this->mayManage($user, $companyId)
            || $this->approversFor($booking)->contains(fn (User $other): bool => (int) $other->getKey() === (int) $user->getKey());
    }

    /**
     * The requester (still a member), someone who manages bookings, or
     * someone who may decide on it. The screens hide Cancel with this and
     * cancel() refuses with it: one rule.
     */
    public function mayCancel(User $user, VehicleBooking $booking): bool
    {
        return $this->isOwnBooking($user, $booking)
            || $this->mayManage($user, (int) $booking->company_id)
            || $this->mayDecide($user, $booking);
    }

    public function isOwnBooking(User $user, VehicleBooking $booking): bool
    {
        return (int) $booking->requester_id === (int) $user->getKey()
            && $this->isMember($user, (int) $booking->company_id);
    }

    public function mayManage(User $user, int $companyId): bool
    {
        return $this->isMember($user, $companyId)
            && FleetAccess::enabledFor($companyId)
            && $this->holds($user, self::PERMISSION_MANAGE, $companyId);
    }

    /**
     * Whether this person may ask for a vehicle in that company: the same
     * three checks request() makes (membership, Fleet on, the create
     * right), so the phone's `fleet_booking` flag never offers a form that
     * request() then refuses.
     */
    public function mayRequest(User $user, int $companyId): bool
    {
        return $companyId !== 0
            && $this->isMember($user, $companyId)
            && FleetAccess::enabledFor($companyId)
            && $this->holds($user, self::PERMISSION_CREATE, $companyId);
    }

    /**
     * Whether this person sees every booking of the company (to review or
     * manage them), not only their own. The resource list asks this.
     */
    public function mayReview(User $user, int $companyId): bool
    {
        // The Fleet switch for both branches (B6): mayManage() asked it, but
        // an approver of a company that switched Fleet off still passed, and
        // the Overview card and the vehicle's Bookings tab rely on this alone.
        return FleetAccess::enabledFor($companyId)
            && ($this->mayManage($user, $companyId) || $this->holdsApprove($user, $companyId));
    }

    /**
     * The vehicles a form may offer for a period: bookable vehicles of that
     * company with no clash (B3). The same rule the request and the approval
     * check, so a vehicle offered here is refused only if someone else took
     * it in the meantime.
     *
     * @return Collection<int, Vehicle>
     */
    public function freeVehicles(int $companyId, CarbonInterface $from, CarbonInterface $until, ?int $ignoreBookingId = null): Collection
    {
        if ($companyId === 0 || $until->lessThanOrEqualTo($from)) {
            return collect();
        }

        return Vehicle::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('company_id', $companyId)
            ->bookable()
            ->orderBy('registration_no')
            ->get()
            ->filter(fn (Vehicle $vehicle): bool => $this->availability->clashFor($vehicle, $from, $until, $ignoreBookingId) === null)
            ->values();
    }

    protected function assertMayRequest(User $requester, int $companyId): void
    {
        if ($companyId === 0 || ! $this->isMember($requester, $companyId)) {
            throw ValidationException::withMessages(['vehicle_id' => __(self::LANG.'.vehicle-unknown')]);
        }

        FleetAccess::ensureEnabled($companyId);

        if (! $this->holds($requester, self::PERMISSION_CREATE, $companyId)) {
            throw ValidationException::withMessages(['vehicle_id' => __(self::LANG.'.no-permission')]);
        }
    }

    /**
     * VB5: someone who will drive themselves must be an active driver of the
     * company (linked to their employee record) whose licence is still valid
     * when the booking ends - but only in a company that keeps driver
     * records. A company with none is not blocked (the form warns instead):
     * refusing there would stop every booking of a company that never used
     * the drivers list. A licence with no expiry date on record is accepted.
     */
    protected function assertMayDrive(User $requester, int $companyId, CarbonInterface $until): ?int
    {
        $drivers = Driver::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('company_id', $companyId)
            ->where('is_active', true);

        if (! (clone $drivers)->exists()) {
            return null;
        }

        $employeeId = $this->employeeOf($requester, $companyId)?->getKey();
        $driver = $employeeId ? (clone $drivers)->where('employee_id', $employeeId)->first() : null;

        if (! $driver) {
            throw ValidationException::withMessages(['needs_driver' => __(self::LANG.'.licence-required')]);
        }

        if ($driver->isLicenseExpired(Carbon::instance($until))) {
            throw ValidationException::withMessages(['needs_driver' => __(self::LANG.'.licence-expired', [
                'date' => $driver->license_expires_at->format('d M Y'),
            ])]);
        }

        return (int) $driver->getKey();
    }

    protected function assertBookableVehicle(Vehicle $vehicle): void
    {
        if (! $vehicle->is_active || ! $vehicle->is_bookable) {
            throw ValidationException::withMessages(['vehicle_id' => __(self::LANG.'.not-bookable')]);
        }
    }

    protected function assertFree(Vehicle $vehicle, CarbonInterface $from, CarbonInterface $until, ?int $ignoreBookingId = null): void
    {
        $clash = $this->availability->clashFor($vehicle, $from, $until, $ignoreBookingId);

        if ($clash !== null) {
            throw ValidationException::withMessages(['vehicle_id' => __(self::LANG.'.clash.'.$clash, ['vehicle' => $vehicle->registration_no])]);
        }
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function period(array $data, int $companyId): array
    {
        try {
            $startsAt = Carbon::parse($data['starts_at'] ?? null);
            $endsAt = Carbon::parse($data['ends_at'] ?? null);
        } catch (\Throwable) {
            throw ValidationException::withMessages(['starts_at' => __(self::LANG.'.period')]);
        }

        if (blank($data['starts_at'] ?? null) || blank($data['ends_at'] ?? null) || $endsAt->lessThanOrEqualTo($startsAt)) {
            throw ValidationException::withMessages(['ends_at' => __(self::LANG.'.period')]);
        }

        // A few minutes' grace for a form filled in at the last moment.
        if ($startsAt->lessThan(now()->subMinutes(15))) {
            throw ValidationException::withMessages(['starts_at' => __(self::LANG.'.in-past')]);
        }

        $maxHours = CompanySetting::forCompany($companyId)->booking_max_hours;

        if ($maxHours !== null && $startsAt->diffInMinutes($endsAt) > $maxHours * 60) {
            throw ValidationException::withMessages(['ends_at' => __(self::LANG.'.too-long', ['hours' => $maxHours])]);
        }

        return [$startsAt, $endsAt];
    }

    /**
     * @param  list<BookingState>  $from
     * @param  array<string, mixed>  $values
     */
    protected function move(VehicleBooking $booking, array $from, array $values): void
    {
        DB::transaction(function () use ($booking, $from, $values): void {
            $locked = VehicleBooking::withoutGlobalScopes()->whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->state, $from, true)) {
                throw ValidationException::withMessages(['state' => __(self::LANG.'.already-decided')]);
            }

            $locked->forceFill($values)->save();
        });

        $booking->refresh();
    }

    /**
     * Store one pick-up or return photo (B5). Only for someone who may record
     * the hand-over; the type is read from the content, never the name or
     * the browser's claim, and the file gets our own random name under the
     * booking's company prefix (the public disk serves it).
     */
    public function storePhoto(UploadedFile $file, VehicleBooking $booking, User $actor): string
    {
        $booking = $this->fresh($booking);

        if (! $this->mayHandOver($actor, $booking)) {
            throw ValidationException::withMessages(['photos' => __(self::LANG.'.not-handover')]);
        }

        $content = $file->get();
        $mime = is_string($content) ? (new finfo(FILEINFO_MIME_TYPE))->buffer($content) : false;

        if (! is_string($content)
            || strlen($content) > self::PHOTO_MAX_KB * 1024
            || ! is_string($mime)
            || ! array_key_exists($mime, self::PHOTO_TYPES)) {
            throw ValidationException::withMessages(['photos' => __(self::LANG.'.photo-type')]);
        }

        $path = CompanyStorage::run(
            (int) $booking->company_id,
            fn (): string|false => $file->storeAs(self::PHOTO_DIRECTORY, Str::random(40).'.'.self::PHOTO_TYPES[$mime], 'public'),
        );

        if (! is_string($path) || ! static::isPhotoPath($path)) {
            throw ValidationException::withMessages(['photos' => __(self::LANG.'.photo-type')]);
        }

        return $path;
    }

    /**
     * One file directly in the photo folder with one of our own extensions:
     * never a sub-path, a traversal, or a path typed into the request.
     */
    public static function isPhotoPath(mixed $path): bool
    {
        $extensions = implode('|', array_unique(array_values(self::PHOTO_TYPES)));

        return is_string($path)
            && preg_match('#^'.preg_quote(self::PHOTO_DIRECTORY, '#').'/[A-Za-z0-9]{40}\.('.$extensions.')$#', $path) === 1;
    }

    /**
     * @return list<string>
     */
    protected function photos(mixed $paths): array
    {
        $paths = array_values(array_filter((array) $paths, fn ($path): bool => filled($path)));

        if (count($paths) > self::PHOTOS_PER_STAGE) {
            throw ValidationException::withMessages(['photos' => __(self::LANG.'.photo-count', ['count' => self::PHOTOS_PER_STAGE])]);
        }

        foreach ($paths as $path) {
            if (! static::isPhotoPath($path)) {
                throw ValidationException::withMessages(['photos' => __(self::LANG.'.photo-type')]);
            }
        }

        return $paths;
    }

    protected function odometer(mixed $value): float
    {
        if (! is_numeric($value) || (float) $value < 0 || (float) $value > 9_999_999) {
            throw ValidationException::withMessages(['odometer' => __(self::LANG.'.odometer-required')]);
        }

        return round((float) $value, 1);
    }

    protected function fuel(mixed $value): ?int
    {
        if (blank($value)) {
            return null;
        }

        if (! is_numeric($value) || (int) $value < 0 || (int) $value > 100) {
            throw ValidationException::withMessages(['fuel' => __(self::LANG.'.fuel-range')]);
        }

        return (int) $value;
    }

    /**
     * VB8. Only where Maintenance is installed and granted to the vehicle's
     * company, and the vehicle is linked to that company's equipment with a
     * team (a request cannot exist without one). Otherwise nothing is
     * created and the keepers' notice still reports the damage.
     */
    protected function openMaintenanceRequest(VehicleBooking $booking, string $note): ?int
    {
        $companyId = (int) $booking->company_id;

        if (! Package::isPluginInstalled('maintenance') || ! PluginEntitlement::enabledForCompany('maintenance', $companyId)) {
            return null;
        }

        $vehicle = Vehicle::withoutGlobalScopes()->whereKey($booking->vehicle_id)->first();
        $equipment = $vehicle?->equipment_id
            ? Equipment::withoutGlobalScopes()->whereNull('deleted_at')->where('company_id', $companyId)->find($vehicle->equipment_id)
            : null;

        if (! $equipment || ! $equipment->maintenance_team_id) {
            return null;
        }

        $request = new MaintenanceRequest;
        $request->forceFill([
            'name'                => mb_substr(__('fleet::bookings.maintenance.name', ['vehicle' => $vehicle->registration_no]), 0, 255),
            // Stored as text; escaped because Maintenance may render it.
            'description'         => e($note),
            'maintenance_type'    => MaintenanceRequestType::CORRECTIVE,
            'requested_at'        => now()->toDateString(),
            'equipment_id'        => $equipment->getKey(),
            'maintenance_team_id' => $equipment->maintenance_team_id,
            'user_id'             => $equipment->technician_user_id,
            'company_id'          => $companyId,
        ])->save();

        return (int) $request->getKey();
    }

    /**
     * Everyone in the company who manages bookings, else who may approve them.
     *
     * @return Collection<int, User>
     */
    protected function keepers(int $companyId): Collection
    {
        $members = $this->members($companyId);
        $managers = $members->filter(fn (User $user): bool => $this->holds($user, self::PERMISSION_MANAGE, $companyId));

        return ($managers->isNotEmpty() ? $managers : $members->filter(fn (User $user): bool => $this->holdsApprove($user, $companyId)))->values();
    }

    protected function fresh(VehicleBooking $booking): VehicleBooking
    {
        // Past the scopes: the decider may be working in another company,
        // and membership of the booking's company is checked by every caller.
        return VehicleBooking::withoutGlobalScopes()->whereNull('deleted_at')->findOrFail($booking->getKey());
    }

    protected function lockVehicle(Vehicle $vehicle): void
    {
        Vehicle::withoutGlobalScopes()->whereKey($vehicle->getKey())->lockForUpdate()->first();
    }

    protected function employeeOf(User $user, int $companyId): ?Employee
    {
        return Employee::withoutGlobalScopes()
            ->where('user_id', $user->getKey())
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->first();
    }

    /**
     * @return Collection<int, User>
     */
    protected function members(int $companyId): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->whereIn('id', DB::table('user_allowed_companies')->where('company_id', $companyId)->select('user_id'))
            ->get();
    }

    protected function isMember(User $user, int $companyId): bool
    {
        // Membership first: a global role is true for every company id.
        return $user->is_active
            && in_array($companyId, app(TenantRoleResolver::class)->membershipIds($user), true);
    }

    protected function holdsApprove(User $user, int $companyId): bool
    {
        return $user->is_active && $this->isMember($user, $companyId) && $this->holds($user, self::PERMISSION_APPROVE, $companyId);
    }

    protected function holds(User $user, string $permission, int $companyId): bool
    {
        try {
            return $user->hasPermissionInCompany($permission, $companyId);
        } catch (PermissionDoesNotExist) {
            // Not generated yet (permissions sync pending): denied, not an error.
            return false;
        }
    }

    /**
     * An in-app notice. Names and the vehicle are people's own text, so they
     * are escaped: Filament prints the body as HTML.
     */
    protected function tell(?User $user, string $event, VehicleBooking $booking): void
    {
        if (! $user instanceof User || ! $user->is_active) {
            return;
        }

        $vehicle = $booking->vehicle_id
            ? (string) Vehicle::withoutGlobalScopes()->whereKey($booking->vehicle_id)->value('registration_no')
            : (string) VehicleType::withoutGlobalScopes()->whereKey($booking->vehicle_type_id)->value('name');

        $title = __('fleet::bookings.notices.'.$event.'.title');
        $body = __('fleet::bookings.notices.'.$event.'.body', $this->noticeValues($booking, $vehicle));

        Notification::make()
            ->title($title)
            ->body(e($body))
            ->sendToDatabase($user);

        $this->email($user, $booking, $title, $body);
        $this->sms($user, $booking, $body);

        // Phone alert (2026-12-31): a request waiting is an approval for its
        // reviewer; a decision is the requester's booking. Same words as the
        // notice, which this person already receives. Only these three: the
        // app maps the type to a screen.
        $pushType = match ($event) {
            'requested'           => 'approval',
            'approved', 'refused' => 'booking',
            default               => null,
        };

        if ($pushType !== null) {
            app(PushNotifications::class)->send(
                (int) $booking->company_id,
                [$user],
                $pushType,
                (int) $booking->getKey(),
                'fleet::bookings.notices.'.$event.'.title',
                'fleet::bookings.notices.'.$event.'.body',
                $this->noticeValues($booking, $vehicle),
            );
        }
    }

    /**
     * @return array<string, string>
     */
    protected function noticeValues(VehicleBooking $booking, ?string $vehicle = null): array
    {
        $vehicle ??= $booking->vehicle_id
            ? (string) Vehicle::withoutGlobalScopes()->whereKey($booking->vehicle_id)->value('registration_no')
            : (string) VehicleType::withoutGlobalScopes()->whereKey($booking->vehicle_type_id)->value('name');

        return [
            'vehicle'   => $vehicle,
            'from'      => $booking->starts_at->format('d M Y H:i'),
            'until'     => $booking->ends_at->format('d M Y H:i'),
            'requester' => (string) User::query()->whereKey($booking->requester_id)->value('name'),
        ];
    }

    /**
     * VB7: SMS only when the company switched it on and has its own active
     * provider; never DEKA's MSG91 (D16: a company's own channel or nothing).
     * Sent to the mobile number on the person's employee record in that
     * company. CompanySms::send() absorbs provider failures.
     */
    protected function sms(User $user, VehicleBooking $booking, string $body): void
    {
        $companyId = (int) $booking->company_id;

        if (! CompanySetting::forCompany($companyId)->booking_sms || ! CompanySms::provider($companyId)) {
            return;
        }

        $this->smsTo($booking, $this->employeeOf($user, $companyId)?->mobile_phone, $body);
    }

    /**
     * The SMS itself, under the same VB7 rules: the booking_sms switch and
     * the company's own provider, never DEKA's. Shared by sms() and the
     * driver notice, so a driver with no login is told by the same rule.
     */
    protected function smsTo(VehicleBooking $booking, mixed $phone, string $body): void
    {
        $companyId = (int) $booking->company_id;

        if (blank($phone) || ! CompanySetting::forCompany($companyId)->booking_sms || ! CompanySms::provider($companyId)) {
            return;
        }

        app(CompanySms::class)->send($companyId, (string) $phone, mb_substr($body, 0, 300));
    }

    /**
     * VB7: the same notice by email, through the booking's company's mail
     * server when it has one (CompanyMailer, D16), never chosen by who acted.
     * A mail failure is reported and never undoes or stops the booking.
     */
    protected function email(User $user, VehicleBooking $booking, string $title, string $body): void
    {
        if (blank($user->email)) {
            return;
        }

        $companyId = (int) $booking->company_id;

        try {
            $url = VehicleBookingResource::getUrl('index', panel: 'admin');
        } catch (\Throwable) {
            $url = null;
        }

        try {
            CompanyMailer::deliver($companyId, fn ($mailer) => $mailer
                ->to($user->email)
                ->send(new BookingNoticeMail($title, $body, CompanyMailer::fromAddress($companyId), $url)));
        } catch (\Throwable $exception) {
            report($exception);
        }
    }
}
