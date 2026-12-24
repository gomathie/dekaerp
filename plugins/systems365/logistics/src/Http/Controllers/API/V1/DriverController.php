<?php

namespace Systems365\Logistics\Http\Controllers\API\V1;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Systems365\Fleet\Enums\FuelType;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\FuelEntry;
use Systems365\Fleet\Services\VehicleLogService;
use Systems365\Fleet\Support\FleetFiles;
use Systems365\Logistics\Enums\ProofCaptureChannel;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Enums\StopState;
use Systems365\Logistics\Enums\StopType;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Exceptions\InvalidShipmentTransition;
use Systems365\Logistics\Exceptions\InvalidTripTransition;
use Systems365\Logistics\Exceptions\TripNotDispatchable;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Models\Stop;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Services\DeliveryService;
use Systems365\Logistics\Services\DispatchService;
use Systems365\Logistics\Services\DriverProblems;
use Systems365\Logistics\Services\PodData;
use Systems365\Logistics\Support\DriverAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Services\IdempotentWrites;
use Systems365\Support\Support\PhoneTime;
use Systems365\Support\Support\WebSession;

/**
 * The driver's own trips on the phone (user decision, 2026-12-23). A driver
 * is the person whose employee record is an active Fleet driver of the
 * company (DriverAccess); they see and act on the trips that name their
 * driver profile, and nothing else.
 *
 * Every write goes through the web's own services (DispatchService,
 * DeliveryService, VehicleLogService, DriverProblems), which keep their
 * permission, module and state rules. This controller only reads, shapes and
 * maps; it decides nothing. A trip or stop that is not this driver's, in
 * this company, is one 404, so an id never confirms another driver's trip.
 */
class DriverController
{
    public const PHOTO_MAX_KB = 5120;

    public function __construct(
        protected DispatchService $dispatch,
        protected DeliveryService $delivery,
    ) {}

    public function trips(Request $request): JsonResponse
    {
        return $this->asDriver($request, function (User $user, int $companyId, Driver $driver): JsonResponse {
            $trips = $this->query($companyId, $driver)
                ->where(fn ($query) => $query
                    ->whereNotIn('state', [TripState::COMPLETED->value, TripState::CANCELLED->value])
                    ->orWhere(fn ($done) => $done->where('state', TripState::COMPLETED->value)->where('actual_end_at', '>=', now()->startOfDay())))
                ->orderByRaw('planned_start_at is null, planned_start_at')
                ->orderBy('id')
                ->limit(100)
                ->get();

            return response()->json(['data' => $trips->map(fn (Trip $trip): array => $this->row($trip))->values()]);
        });
    }

    public function show(Request $request, int $trip): JsonResponse
    {
        return $this->asDriver($request, fn (User $user, int $companyId, Driver $driver): JsonResponse => response()->json([
            'data' => $this->row($this->ownTrip($companyId, $driver, $trip)),
        ]));
    }

    public function start(Request $request, int $trip): JsonResponse
    {
        return $this->onTrip($request, $trip, 'start', [], fn (Trip $record, array $data) => $this->dispatch->start($record, PhoneTime::parse($data['happened_at'] ?? null)));
    }

    public function complete(Request $request, int $trip): JsonResponse
    {
        return $this->onTrip($request, $trip, 'complete', [], fn (Trip $record, array $data) => $this->dispatch->complete($record, PhoneTime::parse($data['happened_at'] ?? null)));
    }

    public function deliver(Request $request, int $trip, int $stop): JsonResponse
    {
        $rules = [
            'recipient_name'         => ['required', 'string', 'max:255'],
            'recipient_id_reference' => ['nullable', 'string', 'max:100'],
            'notes'                  => ['nullable', 'string', 'max:2000'],
            'latitude'               => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'              => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy_m'             => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'photo'                  => ['nullable', 'file', 'max:'.self::PHOTO_MAX_KB],
            'signature'              => ['nullable', 'file', 'max:'.self::PHOTO_MAX_KB],
            'photo_base64'           => ['nullable', 'string', 'max:7000000'],
            'signature_base64'       => ['nullable', 'string', 'max:7000000'],
        ];

        return $this->onTrip($request, $trip, 'deliver.'.$stop, $rules, function (Trip $record, array $data, Driver $driver) use ($request, $stop): void {
            $shipment = $this->deliveryShipment($record, $stop);

            $this->delivery->deliver($shipment, new PodData(
                recipientName: $data['recipient_name'],
                receivedAt: PhoneTime::parse($data['happened_at'] ?? null) ?? now(),
                stopId: $stop,
                notes: $data['notes'] ?? null,
                photo: $this->file($request, 'photo'),
                signature: $this->file($request, 'signature'),
                capturedVia: ProofCaptureChannel::MOBILE_APP,
                latitude: isset($data['latitude']) ? (float) $data['latitude'] : null,
                longitude: isset($data['longitude']) ? (float) $data['longitude'] : null,
                accuracyM: isset($data['accuracy_m']) ? (float) $data['accuracy_m'] : null,
                recipientIdReference: $data['recipient_id_reference'] ?? null,
                // Who was at the door is this trip's driver, never a value
                // from the request.
                driverId: (int) $driver->getKey(),
            ));
        });
    }

    public function fail(Request $request, int $trip, int $stop): JsonResponse
    {
        return $this->onTrip($request, $trip, 'fail.'.$stop, ['reason' => ['required', 'string', 'max:2000']],
            fn (Trip $record, array $data)                             => $this->delivery->fail($this->deliveryShipment($record, $stop), $data['reason'], PhoneTime::parse($data['happened_at'] ?? null)));
    }

    public function fuel(Request $request, int $trip): JsonResponse
    {
        $rules = [
            'litres'         => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'amount'         => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'odometer'       => ['required', 'numeric', 'min:0', 'max:9999999'],
            'fuel_type'      => ['required', 'string', 'in:'.implode(',', array_column(FuelType::cases(), 'value'))],
            'station'        => ['nullable', 'string', 'max:255'],
            'notes'          => ['nullable', 'string', 'max:2000'],
            'receipt'        => ['nullable', 'file', 'max:'.FleetFiles::MAX_KB],
            'receipt_base64' => ['nullable', 'string', 'max:14000000'],
        ];

        return $this->onTrip($request, $trip, 'fuel', $rules, function (Trip $record, array $data, Driver $driver) use ($request): void {
            if (! $record->vehicle_id) {
                throw ValidationException::withMessages(['trip' => __('logistics::driver-api.errors.no-vehicle')]);
            }

            $receipt = $this->file($request, 'receipt');
            $path = $receipt ? FleetFiles::store($receipt, (int) $record->company_id, FuelEntry::FILE_DIRECTORY, 'receipt') : null;

            try {
                app(VehicleLogService::class)->recordFuel([
                    // The trip's own vehicle and driver: the phone never names them.
                    'vehicle_id'   => $record->vehicle_id,
                    'driver_id'    => $driver->getKey(),
                    'filled_at'    => PhoneTime::parse($data['happened_at'] ?? null) ?? now(),
                    'fuel_type'    => $data['fuel_type'],
                    'litres'       => $data['litres'],
                    'amount'       => $data['amount'],
                    'odometer'     => $data['odometer'],
                    'station'      => $data['station'] ?? null,
                    'notes'        => $data['notes'] ?? null,
                    'receipt_path' => $path,
                ]);
            } catch (\Throwable $exception) {
                if ($path) {
                    Storage::disk('public')->delete($path);
                }

                throw $exception;
            }
        });
    }

    public function problem(Request $request, int $trip): JsonResponse
    {
        return $this->onTrip($request, $trip, 'problem', [
            'kind'        => ['required', 'string', 'in:'.implode(',', DriverProblems::KINDS)],
            'description' => ['required', 'string', 'max:2000'],
        ], fn (Trip $record, array $data, Driver $driver, User $user) => app(DriverProblems::class)->report($user, $record, $data['kind'], $data['description'], PhoneTime::parse($data['happened_at'] ?? null)));
    }

    /**
     * The services read the person from the web guard; WebSession lends it
     * for this request only. Someone who is not a driver of this company
     * gets the same 404 as a missing trip.
     *
     * @param  Closure(User, int, Driver): JsonResponse  $callback
     */
    protected function asDriver(Request $request, Closure $callback): JsonResponse
    {
        return WebSession::during($request->user(), function () use ($request, $callback): JsonResponse {
            $companyId = (int) current_company_id();
            $driver = DriverAccess::driverFor($request->user(), $companyId);

            abort_unless($driver, 404);

            return $callback($request->user(), $companyId, $driver);
        });
    }

    /**
     * Every write takes the Idempotency-Key, as the booking API does: a
     * replay with the same key and body answers the trip as it is now and
     * runs nothing, so a delivery or fuel entry sent twice on a weak network
     * is recorded once. Files enter the body by their content hash, never
     * their temporary path, which changes on every request.
     *
     * @param  array<string, mixed>  $rules
     * @param  Closure(Trip, array<string, mixed>, Driver, User): mixed  $action
     */
    protected function onTrip(Request $request, int $id, string $scope, array $rules, Closure $action): JsonResponse
    {
        return $this->asDriver($request, function (User $user, int $companyId, Driver $driver) use ($request, $id, $scope, $rules, $action): JsonResponse {
            $record = $this->ownTrip($companyId, $driver, $id);
            // Every write may say when it happened on the phone (user,
            // 2026-12-24): a record kept offline is sent later. Checked
            // before the key is claimed, so a refused time leaves it free.
            $data = $request->validate($rules + ['happened_at' => ['nullable', 'date']]);
            PhoneTime::parse($data['happened_at'] ?? null);

            $body = ['trip' => $id] + collect($data)->except(['photo', 'signature', 'receipt', 'photo_base64', 'signature_base64', 'receipt_base64'])->all();

            foreach (['photo', 'signature', 'receipt'] as $field) {
                $file = $request->file($field);
                $encoded = $request->input($field.'_base64');
                $body[$field] = $file instanceof UploadedFile
                    ? (string) hash_file('sha256', $file->getRealPath())
                    : (filled($encoded) ? hash('sha256', (string) $encoded) : null);
            }

            return app(IdempotentWrites::class)->run($request, $companyId, 'logistics.driver.'.$scope, $body,
                function () use ($action, $record, $data, $driver, $user, $id): int {
                    // Asked again inside the write: the driver may have been
                    // taken off the trip since it was read.
                    if (! DriverAccess::mayDriveTrip($user, $record->refresh())) {
                        abort(404);
                    }

                    $this->mapped(fn () => $action($record, $data, $driver, $user));

                    return $id;
                },
                fn (int $tripId, bool $replayed): ?JsonResponse => response()->json([
                    'data' => $this->row($this->ownTrip($companyId, $driver, $tripId)),
                ]),
            );
        });
    }

    /**
     * The services refuse a wrong state with their own exceptions. The app
     * shows a refusal beside a field, so each becomes a 422 on `state` with
     * the service's own (translated) message.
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
        } catch (InvalidTripTransition|InvalidShipmentTransition|TripNotDispatchable $exception) {
            throw ValidationException::withMessages(['state' => $exception->getMessage()]);
        }
    }

    /**
     * A photo comes as an upload or, from apps that cannot send multipart,
     * as base64. Base64 becomes a temporary upload; DeliveryService and
     * FleetFiles then read its type from the bytes, never the name.
     */
    protected function file(Request $request, string $field): ?UploadedFile
    {
        $file = $request->file($field);

        if ($file instanceof UploadedFile) {
            return $file;
        }

        $encoded = (string) $request->input($field.'_base64', '');

        if ($encoded === '') {
            return null;
        }

        $encoded = preg_replace('/^data:[^;,]+;base64,/', '', $encoded) ?? '';
        $bytes = base64_decode($encoded, true);

        if ($bytes === false || $bytes === '') {
            throw ValidationException::withMessages([$field => __('validation.file', ['attribute' => $field])]);
        }

        $path = tempnam(sys_get_temp_dir(), 'drv');

        if ($path === false) {
            throw new RuntimeException('No temporary file.');
        }

        file_put_contents($path, $bytes);

        return new UploadedFile($path, $field, null, null, true);
    }

    /** The delivery stop must be on this trip; its shipment is read through the service's own scope. */
    protected function deliveryShipment(Trip $trip, int $stopId): Shipment
    {
        $stop = Stop::withoutGlobalScopes()
            ->where('trip_id', $trip->getKey())
            ->where('company_id', $trip->company_id)
            ->where('type', StopType::DELIVERY->value)
            ->find($stopId);

        if (! $stop || ! $stop->shipment_id) {
            abort(404);
        }

        return Shipment::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('company_id', $trip->company_id)
            ->findOrFail($stop->shipment_id);
    }

    protected function query(int $companyId, Driver $driver)
    {
        return Trip::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('company_id', $companyId)
            ->where('driver_id', $driver->getKey())
            ->with([
                'vehicle' => fn ($query) => $query->withoutGlobalScopes(),
                'stops'   => fn ($query) => $query->withoutGlobalScopes()->orderBy('sequence'),
            ]);
    }

    protected function ownTrip(int $companyId, Driver $driver, int $id): Trip
    {
        $trip = $this->query($companyId, $driver)->find($id);

        abort_unless($trip, 404);

        return $trip;
    }

    /** @return array<string, mixed> */
    protected function row(Trip $trip): array
    {
        $shipments = Shipment::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('company_id', $trip->company_id)
            ->whereIn('id', $trip->stops->pluck('shipment_id')->filter()->unique())
            ->with(['customer' => fn ($query) => $query->withoutGlobalScopes()])
            ->get()
            ->keyBy('id');

        $open = in_array($trip->state, [TripState::DISPATCHED, TripState::IN_PROGRESS], true);

        return [
            'id'               => $trip->id,
            'name'             => $trip->name,
            'state'            => $trip->state->value,
            'state_label'      => $trip->state->getLabel(),
            'planned_start_at' => $trip->planned_start_at?->toIso8601String(),
            'planned_end_at'   => $trip->planned_end_at?->toIso8601String(),
            'actual_start_at'  => $trip->actual_start_at?->toIso8601String(),
            'actual_end_at'    => $trip->actual_end_at?->toIso8601String(),
            'vehicle'          => $trip->vehicle ? [
                'id'           => $trip->vehicle->id,
                'name'         => $trip->vehicle->name,
                'registration' => $trip->vehicle->registration_no,
            ] : null,
            'stops' => $trip->stops->map(function (Stop $stop) use ($shipments, $trip): array {
                $shipment = $shipments->get($stop->shipment_id);
                $deliverable = $stop->type === StopType::DELIVERY
                    && $trip->state === TripState::IN_PROGRESS
                    && ! in_array($stop->state, [StopState::DEPARTED, StopState::SKIPPED], true)
                    && $shipment?->state === ShipmentState::OUT_FOR_DELIVERY;

                return [
                    'id'                 => $stop->id,
                    'sequence'           => $stop->sequence,
                    'type'               => $stop->type->value,
                    'state'              => $stop->state->value,
                    'contact_name'       => $stop->contact_name,
                    'contact_phone'      => $stop->contact_phone,
                    'instructions'       => $stop->instructions,
                    'planned_arrival_at' => $stop->planned_arrival_at?->toIso8601String(),
                    'latitude'           => $stop->latitude !== null ? (float) $stop->latitude : null,
                    'longitude'          => $stop->longitude !== null ? (float) $stop->longitude : null,
                    'shipment'           => $shipment ? [
                        'id'          => $shipment->id,
                        'name'        => $shipment->name,
                        'state'       => $shipment->state->value,
                        'customer'    => $shipment->customer?->name,
                        'destination' => $shipment->destination_label,
                    ] : null,
                    'actions' => ['deliver' => $deliverable, 'fail' => $deliverable],
                ];
            })->values(),
            // The trip's state only; the services decide again on the write.
            'actions' => [
                'start'    => $trip->state === TripState::DISPATCHED,
                'complete' => $trip->state === TripState::IN_PROGRESS,
                'fuel'     => $open && $trip->vehicle_id !== null,
                'problem'  => ! in_array($trip->state, [TripState::COMPLETED, TripState::CANCELLED], true),
            ],
        ];
    }
}
