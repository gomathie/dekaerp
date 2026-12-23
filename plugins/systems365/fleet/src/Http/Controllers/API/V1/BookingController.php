<?php

namespace Systems365\Fleet\Http\Controllers\API\V1;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Enums\BookingPurpose;
use Systems365\Fleet\Enums\BookingState;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Fleet\Models\VehicleType;
use Systems365\Fleet\Services\VehicleBookingService;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Services\IdempotentWrites;
use Systems365\Support\Support\WebSession;

/**
 * Vehicle bookings on the phone (TRACE365, 2026-12-22). Every write goes
 * through VehicleBookingService, the same rules as the web: membership,
 * Fleet on, the right in that company, the clash check under the vehicle
 * lock and "nobody approves their own". This controller only reads, shapes
 * and maps field names; it decides nothing.
 *
 * Bookings are read past the scopes by id and company, then shown only to
 * the person who booked or to someone who reviews that company's bookings.
 * Every other case is one 404, so an id never confirms another person's
 * booking.
 */
class BookingController
{
    public function __construct(protected VehicleBookingService $bookings) {}

    public function index(Request $request): JsonResponse
    {
        return $this->inFleet($request, function (User $user, int $companyId) use ($request): JsonResponse {
            $filters = (array) $request->query('filter', []);
            $reviewer = $this->bookings->mayReview($user, $companyId);

            $query = $this->query($companyId)->orderByDesc('id');

            // Only a reviewer sees other people's bookings; everyone else
            // gets their own whatever the filter says.
            if (! $reviewer || filter_var($filters['mine'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                $query->where('requester_id', $user->getKey());
            }

            if (filled($filters['state'] ?? null)) {
                $state = BookingState::tryFrom((string) $filters['state']);
                abort_unless($state, 422, __('fleet::exceptions.booking.api.state-unknown'));
                $query->where('state', $state);
            }

            $page = $query->paginate(min(100, max(1, (int) $request->query('per_page', 50))));

            return response()->json([
                'data' => collect($page->items())->map(fn (VehicleBooking $booking): array => $this->row($booking, $user))->values(),
                'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
            ]);
        });
    }

    public function show(Request $request, int $booking): JsonResponse
    {
        return $this->inFleet($request, fn (User $user, int $companyId): JsonResponse => response()->json([
            'data' => $this->row($this->visible($user, $companyId, $booking), $user),
        ]));
    }

    public function options(Request $request): JsonResponse
    {
        return $this->inFleet($request, function (User $user, int $companyId): JsonResponse {
            return response()->json(['data' => [
                'purposes'      => collect(BookingPurpose::cases())->map(fn (BookingPurpose $purpose): array => ['value' => $purpose->value, 'label' => $purpose->getLabel()])->values(),
                'vehicle_types' => VehicleType::withoutGlobalScopes()
                    ->where(fn ($query) => $query->whereNull('company_id')->orWhere('company_id', $companyId))
                    ->orderBy('name')
                    ->get(['id', 'name'])
                    ->map(fn (VehicleType $type): array => ['id' => $type->id, 'name' => $type->name])
                    ->values(),
                'may_request'   => $this->bookings->mayRequest($user, $companyId),
                'may_review'    => $this->bookings->mayReview($user, $companyId),
            ]]);
        });
    }

    public function freeVehicles(Request $request): JsonResponse
    {
        return $this->inFleet($request, function (User $user, int $companyId) use ($request): JsonResponse {
            $data = $request->validate([
                'from'       => ['required', 'date'],
                'until'      => ['required', 'date', 'after:from'],
                'booking_id' => ['nullable', 'integer'],
            ]);

            // A reviewer choosing a car for an approval leaves that booking
            // out of the clash check; anyone else's id is ignored.
            $ignore = filled($data['booking_id'] ?? null) && $this->bookings->mayReview($user, $companyId)
                ? (int) $data['booking_id']
                : null;

            $vehicles = $this->bookings->freeVehicles($companyId, Carbon::parse($data['from']), Carbon::parse($data['until']), $ignore);

            return response()->json(['data' => $vehicles->map(fn (Vehicle $vehicle): array => $this->vehicle($vehicle))->values()]);
        });
    }

    /**
     * Drivers free for a period, for the approve and change-driver pickers:
     * the same shape and rules as vehicles/free. Only for someone who
     * reviews bookings in this company (anyone else gets 404: the list names
     * the company's drivers). booking_id leaves that booking's own driver
     * out of the clash check. Id and name only, never phone or licence.
     */
    public function freeDrivers(Request $request): JsonResponse
    {
        return $this->inFleet($request, function (User $user, int $companyId) use ($request): JsonResponse {
            abort_unless($this->bookings->mayReview($user, $companyId), 404);

            $data = $request->validate([
                'from'       => ['required', 'date'],
                'until'      => ['required', 'date', 'after:from'],
                'booking_id' => ['nullable', 'integer'],
            ]);

            $drivers = $this->bookings->freeDriversFor(
                $companyId,
                Carbon::parse($data['from']),
                Carbon::parse($data['until']),
                filled($data['booking_id'] ?? null) ? (int) $data['booking_id'] : null,
            );

            return response()->json(['data' => $drivers->map(fn ($driver): array => ['id' => (int) $driver->getKey(), 'name' => $driver->name])->values()]);
        });
    }

    public function store(Request $request, IdempotentWrites $writes): JsonResponse
    {
        return $this->inFleet($request, function (User $user, int $companyId) use ($request, $writes): JsonResponse {
            $data = $request->validate([
                'starts_at'       => ['required', 'date'],
                'ends_at'         => ['required', 'date'],
                'purpose'         => ['required', 'string', 'max:50'],
                'reason'          => ['required', 'string', 'max:2000'],
                'destination'     => ['nullable', 'string', 'max:255'],
                'passengers'      => ['nullable', 'integer', 'min:0', 'max:99'],
                'needs_driver'    => ['nullable', 'boolean'],
                'vehicle_id'      => ['nullable', 'integer', 'required_without:vehicle_type_id'],
                'vehicle_type_id' => ['nullable', 'integer'],
            ]);

            return $writes->run($request, $companyId, 'fleet.booking', $data,
                fn (): int                                  => $this->mapped(fn () => $this->bookings->request($user, $data + ['company_id' => $companyId]))->getKey(),
                fn (int $id, bool $replayed): ?JsonResponse => $this->respond($user, $companyId, $id, $replayed ? 200 : 201),
            );
        });
    }

    public function cancel(Request $request, int $booking): JsonResponse
    {
        return $this->act($request, $booking, 'cancel', ['reason'          => ['nullable', 'string', 'max:2000']],
            fn (VehicleBooking $record, User $user, array $data)           => $this->bookings->cancel($record, $user, $data['reason'] ?? null));
    }

    public function approve(Request $request, int $booking): JsonResponse
    {
        return $this->act($request, $booking, 'approve', ['vehicle_id'      => ['nullable', 'integer'], 'driver_id' => ['nullable', 'integer'], 'note' => ['nullable', 'string', 'max:2000']],
            fn (VehicleBooking $record, User $user, array $data)            => $this->bookings->approve($record, $user, isset($data['vehicle_id']) ? (int) $data['vehicle_id'] : null, $data['note'] ?? null, isset($data['driver_id']) ? (int) $data['driver_id'] : null));
    }

    /**
     * Name, change or clear (driver_id null) the driver before pick-up. The
     * service decides who may and which driver; the key replays like every
     * other booking action.
     */
    public function driver(Request $request, int $booking): JsonResponse
    {
        return $this->act($request, $booking, 'driver', ['driver_id' => ['present', 'nullable', 'integer']],
            fn (VehicleBooking $record, User $user, array $data)     => $this->bookings->assignDriver($record, $user, isset($data['driver_id']) ? (int) $data['driver_id'] : null));
    }

    public function refuse(Request $request, int $booking): JsonResponse
    {
        return $this->act($request, $booking, 'refuse', ['reason'          => ['required', 'string', 'max:2000']],
            fn (VehicleBooking $record, User $user, array $data)           => $this->bookings->refuse($record, $user, $data['reason']));
    }

    public function reschedule(Request $request, int $booking): JsonResponse
    {
        return $this->act($request, $booking, 'reschedule', ['starts_at'       => ['required', 'date'], 'ends_at' => ['required', 'date']],
            fn (VehicleBooking $record, User $user, array $data)               => $this->bookings->reschedule($record, $user, $data['starts_at'], $data['ends_at']));
    }

    public function checkOut(Request $request, int $booking): JsonResponse
    {
        return $this->act($request, $booking, 'check-out', $this->handoverRules(),
            fn (VehicleBooking $record, User $user, array $data) => $this->bookings->checkOut($record, $user, [
                'odometer' => $data['odometer'],
                'fuel'     => $data['fuel'] ?? null,
                'photos'   => $this->storePhotos($request, $record, $user),
            ]));
    }

    public function checkIn(Request $request, int $booking): JsonResponse
    {
        return $this->act($request, $booking, 'check-in', $this->handoverRules() + ['damage' => ['nullable', 'boolean'], 'note' => ['nullable', 'string', 'max:2000']],
            fn (VehicleBooking $record, User $user, array $data)                             => $this->bookings->checkIn($record, $user, [
                'odometer' => $data['odometer'],
                'fuel'     => $data['fuel'] ?? null,
                'damage'   => (bool) ($data['damage'] ?? false),
                'note'     => $data['note'] ?? null,
                'photos'   => $this->storePhotos($request, $record, $user),
            ]));
    }

    /**
     * The services read the person from the web guard; WebSession lends it
     * for this request only. The route's plugin middleware asks the
     * company's grant; the company's own Fleet switch is asked here.
     *
     * @param  Closure(User, int): JsonResponse  $callback
     */
    protected function inFleet(Request $request, Closure $callback): JsonResponse
    {
        return WebSession::during($request->user(), function () use ($request, $callback): JsonResponse {
            $companyId = (int) current_company_id();

            abort_unless(FleetAccess::enabledFor($companyId), 403, __('fleet::exceptions.booking.api.not-allowed'));

            return $callback($request->user(), $companyId);
        });
    }

    /**
     * Every action takes the Idempotency-Key (2026-12-23, app agent: a
     * pick-up whose answer was lost on a weak network was refused on retry
     * as "already decided"). A replay with the same key and body answers the
     * stored booking with 200 and runs nothing, so no photo is stored twice.
     * Photos enter the body by their content hash: an upload's temporary
     * path changes on every request and would make a true replay a conflict.
     *
     * @param  array<string, mixed>  $rules
     * @param  Closure(VehicleBooking, User, array<string, mixed>): mixed  $action
     */
    protected function act(Request $request, int $id, string $scope, array $rules, Closure $action): JsonResponse
    {
        return $this->inFleet($request, function (User $user, int $companyId) use ($request, $id, $scope, $rules, $action): JsonResponse {
            $record = $this->visibleForAction($user, $companyId, $id);
            $data = $request->validate($rules);

            $body = ['booking' => $id] + $data;
            $body['photos'] = collect($request->file('photos', []))
                ->map(fn ($file): string => (string) hash_file('sha256', $file->getRealPath()))
                ->values()
                ->all();

            return app(IdempotentWrites::class)->run($request, $companyId, 'fleet.booking.'.$scope, $body,
                function () use ($action, $record, $user, $data, $id): int {
                    $this->mapped(fn () => $action($record, $user, $data));

                    return $id;
                },
                fn (int $bookingId, bool $replayed): ?JsonResponse => $this->respond($user, $companyId, $bookingId, 200),
            );
        });
    }

    /** @return array<string, mixed> */
    protected function handoverRules(): array
    {
        return [
            'odometer' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'fuel'     => ['nullable', 'integer', 'min:0', 'max:100'],
            'photos'   => ['nullable', 'array', 'max:'.VehicleBookingService::PHOTOS_PER_STAGE],
            'photos.*' => ['file', 'max:'.VehicleBookingService::PHOTO_MAX_KB],
        ];
    }

    /**
     * Each photo is checked by its bytes and stored under a random name by
     * the service (storePhoto); only those paths reach the booking.
     *
     * @return list<string>
     */
    protected function storePhotos(Request $request, VehicleBooking $booking, User $user): array
    {
        return collect($request->file('photos', []))
            ->map(fn ($file): string => $this->mapped(fn () => $this->bookings->storePhoto($file, $booking, $user)))
            ->values()
            ->all();
    }

    /**
     * The service names some fields for the web form. The app shows a
     * refusal beside its own field names (agreed 2026-12-22), so the
     * names are mapped here; the message is the service's own.
     *
     * @template T
     *
     * @param  Closure(): T  $call
     * @return T
     */
    protected function mapped(Closure $call): mixed
    {
        try {
            return $call();
        } catch (ValidationException $exception) {
            $names = ['decision_note' => 'reason', 'vehicle_type_id' => 'vehicle_id'];
            $errors = [];

            // The web's "Reload the page." means nothing on a phone (app
            // agent, 2026-12-22): the same refusal in the app's words.
            $changed = __('fleet::exceptions.booking.already-decided');

            foreach ($exception->errors() as $field => $messages) {
                $errors[$names[$field] ?? $field] = array_map(
                    fn (string $message): string => $message === $changed ? __('fleet::exceptions.booking.api.changed') : $message,
                    $messages,
                );
            }

            throw ValidationException::withMessages($errors);
        }
    }

    protected function query(int $companyId)
    {
        return VehicleBooking::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('company_id', $companyId)
            ->with([
                'vehicle'     => fn ($query) => $query->withoutGlobalScopes(),
                'vehicleType' => fn ($query) => $query->withoutGlobalScopes(),
                'driver'      => fn ($query) => $query->withoutGlobalScopes(),
                'requester',
            ]);
    }

    /** Own booking or a reviewer of that company; anything else is not found. */
    protected function visible(User $user, int $companyId, int $id): VehicleBooking
    {
        $booking = $this->query($companyId)->find($id);

        abort_unless(
            $booking && ((int) $booking->requester_id === (int) $user->getKey() || $this->bookings->mayReview($user, $companyId)),
            404,
        );

        return $booking;
    }

    /**
     * An action may also come from someone the service lets act without
     * reviewing (the requester's manager approving), so the service's own
     * rules decide; only a booking nobody may touch is not found.
     */
    protected function visibleForAction(User $user, int $companyId, int $id): VehicleBooking
    {
        $booking = $this->query($companyId)->find($id);

        abort_unless(
            $booking && ((int) $booking->requester_id === (int) $user->getKey()
                || $this->bookings->mayReview($user, $companyId)
                || $this->bookings->mayDecide($user, $booking)),
            404,
        );

        return $booking;
    }

    protected function respond(User $user, int $companyId, int $id, int $status): JsonResponse
    {
        $booking = $this->query($companyId)->find($id);

        abort_unless($booking, 404);

        return response()->json(['data' => $this->row($booking, $user), 'warnings' => []], $status);
    }

    /** @return array<string, mixed> */
    protected function row(VehicleBooking $booking, User $user): array
    {
        $open = in_array($booking->state, [BookingState::REQUESTED, BookingState::APPROVED], true);
        $mayDecide = $booking->state === BookingState::REQUESTED && $this->bookings->mayDecide($user, $booking);
        $mayHandOver = $this->bookings->mayHandOver($user, $booking);

        return [
            'id'              => $booking->id,
            'state'           => $booking->state->value,
            'state_label'     => $booking->state->getLabel(),
            'vehicle'         => $booking->vehicle ? $this->vehicle($booking->vehicle) : null,
            'vehicle_type'    => $booking->vehicleType ? ['id' => $booking->vehicleType->id, 'name' => $booking->vehicleType->name] : null,
            'requester'       => $booking->requester ? ['id' => $booking->requester->id, 'name' => $booking->requester->name] : null,
            'mine'            => (int) $booking->requester_id === (int) $user->getKey(),
            'starts_at'       => $booking->starts_at?->toIso8601String(),
            'ends_at'         => $booking->ends_at?->toIso8601String(),
            'purpose'         => $booking->purpose ? ['value' => $booking->purpose->value, 'label' => $booking->purpose->getLabel()] : null,
            'reason'          => $booking->reason,
            'destination'     => $booking->destination,
            'passengers'      => $booking->passengers,
            'needs_driver'    => (bool) $booking->needs_driver,
            'driver'          => $booking->driver ? ['id' => $booking->driver->id, 'name' => $booking->driver->name] : null,
            'decision_note'   => $booking->decision_note,
            'decided_at'      => $booking->decided_at?->toIso8601String(),
            'checked_out_at'  => $booking->checked_out_at?->toIso8601String(),
            'checked_in_at'   => $booking->checked_in_at?->toIso8601String(),
            'odometer_out'    => $booking->odometer_out !== null ? number_format((float) $booking->odometer_out, 1, '.', '') : null,
            'odometer_in'     => $booking->odometer_in !== null ? number_format((float) $booking->odometer_in, 1, '.', '') : null,
            'fuel_out'        => $booking->fuel_out,
            'fuel_in'         => $booking->fuel_in,
            'damage_reported' => (bool) $booking->damage_reported,
            'return_note'     => $booking->return_note,
            'created_at'      => $booking->created_at?->toIso8601String(),
            // The service's own rules, asked per booking; the app shows a
            // button only where its action is true and computes nothing.
            'actions'         => [
                'cancel'     => $open && $this->bookings->mayCancel($user, $booking),
                'approve'    => $mayDecide,
                'refuse'     => $mayDecide,
                'reschedule' => $open && $this->bookings->mayManage($user, (int) $booking->company_id),
                // Same two checks assignDriver() repeats, so the app's Change
                // driver button matches what the server accepts.
                'driver'     => $this->bookings->mayChangeDriver($booking) && $this->bookings->mayDecide($user, $booking),
                'check_out'  => $booking->state === BookingState::APPROVED && $mayHandOver
                    && now()->greaterThanOrEqualTo($booking->starts_at->copy()->subMinutes(VehicleBookingService::PICKUP_OPENS_MINUTES)),
                'check_in'   => $booking->state === BookingState::IN_USE && $mayHandOver,
            ],
        ];
    }

    /** @return array<string, mixed> */
    protected function vehicle(Vehicle $vehicle): array
    {
        return [
            'id'           => $vehicle->id,
            'name'         => $vehicle->name,
            'registration' => $vehicle->registration_no,
        ];
    }
}
