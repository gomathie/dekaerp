<?php

namespace Systems365\WaterFactory\Http\Controllers\API\V1;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\BodyParam;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\Subgroup;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\ProductTracking;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Manufacturing\Models\BillOfMaterial;
use Systems365\Manufacturing\Models\BillOfMaterialLine;
use Systems365\Support\Services\IdempotentWrites;
use Systems365\WaterFactory\Enums\ShiftState;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Services\ShiftService;

/**
 * A shift's output from the phone (2026-12-19): the web's "new shift" and
 * "submit" in one transaction, so a refused shift leaves no draft behind.
 * Stock, the manufacturing order and the held lot are ShiftService's.
 */
#[Group('Water Factory API Management')]
#[Subgroup('Shifts', 'Record what a shift produced')]
#[Authenticated]
class ShiftController extends Controller
{
    protected const CREATE = 'create_water_factory_shift';

    #[Endpoint('What the shift form may offer', 'The company\'s shift names, and each product that has a bill of materials with the materials it uses. lots is filled for a material that must be named by lot.')]
    #[Response(status: 200, description: 'Form options', content: '{"data":{"shift_names":["morning","afternoon","night"],"products":[{"id":4,"name":"Sachet water 500 ml","uom":"Units","components":[{"product_id":9,"name":"Printed film","uom":"kg","needs_lot":true,"lots":[{"id":17,"name":"FILM-1"}]}]}]}}')]
    #[Response(status: 403, description: 'May not record shifts', content: '{"message": "You cannot do this."}')]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function formOptions(Request $request): JsonResponse
    {
        return $this->inFactory($request, self::CREATE, function (int $companyId): JsonResponse {
            $boms = $this->boms($companyId);
            $lots = $this->lotsInStock($companyId, $boms);

            return response()->json(['data' => [
                'shift_names' => CompanySetting::forCompany($companyId)->shiftNames(),
                'products'    => $boms->map(fn (BillOfMaterial $bom): array => [
                    'id'         => $bom->product->id,
                    'name'       => $bom->product->name,
                    'uom'        => $bom->product->uom?->name,
                    'components' => $bom->lines->map(fn (BillOfMaterialLine $line): array => [
                        'product_id' => $line->product_id,
                        'name'       => $line->product?->name,
                        'uom'        => $line->uom?->name,
                        'needs_lot'  => $this->needsLot($line),
                        'lots'       => $lots[$line->product_id] ?? [],
                    ])->values()->all(),
                ])->values()->all(),
            ]]);
        });
    }

    #[Endpoint('Submit a shift', 'Records and submits one shift: its production order is made, the materials are used and the batch is put on hold for the quality check. submission_key makes it safe to send again: the same key and body answers 200 with the stored shift, another body 409. The shift makes its own production order, so no order can be named.')]
    #[BodyParam('submission_key', 'string', 'Made once by the app for this shift, e.g. a UUID.', required: true, example: '2f6a3f3e-6d41-4b0e-9a51-0b8f5f0b7c77')]
    #[BodyParam('product_id', 'integer', 'The product made, from the form options.', required: true, example: 4)]
    #[BodyParam('produced_on', 'string', 'The day of the shift, not in the future.', required: true, example: '2026-12-19')]
    #[BodyParam('shift_name', 'string', 'One of the company\'s shift names.', required: true, example: 'morning')]
    #[BodyParam('good_quantity', 'number', 'Good units made.', required: true, example: 400)]
    #[BodyParam('rejected_quantity', 'number', 'Rejected sachets, counted one by one and never in bags, whatever the unit of the product.', required: false, example: 6)]
    #[BodyParam('materials', 'object[]', 'What was really used of every component of the product.', required: true, example: [['product_id' => 9, 'quantity' => 4.5]])]
    #[BodyParam('materials[].product_id', 'integer', 'The component.', required: true, example: 9)]
    #[BodyParam('materials[].quantity', 'number', 'The quantity used, 0 or more.', required: true, example: 4.5)]
    #[BodyParam('film_lot_id', 'integer', 'The film lot used, when the film needs a lot.', required: false, example: 17)]
    #[BodyParam('downtime_minutes', 'integer', 'Minutes the line stood still.', required: false, example: 20)]
    #[BodyParam('downtime_reason', 'string', 'Why.', required: false, example: 'Power cut')]
    #[BodyParam('notes', 'string', 'Anything else.', required: false, example: 'Second film roll opened')]
    #[Response(status: 201, description: 'Submitted', content: '{"data":{"id":12,"submission_key":"2f6a3f3e-6d41-4b0e-9a51-0b8f5f0b7c77","state":"submitted","lot":{"id":31,"name":"WF-261219-line-morning"}}}')]
    #[Response(status: 200, description: 'Already stored with this key', content: '{"data":{"id":12,"submission_key":"2f6a3f3e-6d41-4b0e-9a51-0b8f5f0b7c77","state":"submitted","lot":{"id":31,"name":"WF-261219-line-morning"}}}')]
    #[Response(status: 403, description: 'May not record or submit shifts', content: '{"message": "You cannot do this."}')]
    #[Response(status: 409, description: 'Key used for another shift', content: '{"message": "This Idempotency-Key was already used for a different request."}')]
    #[Response(status: 422, description: 'Refused', content: '{"message": "This shift is already recorded for that day.", "errors": {"shift_name": ["This shift is already recorded for that day."]}}')]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function store(Request $request, IdempotentWrites $writes, ShiftService $shifts): JsonResponse
    {
        return $this->inFactory($request, self::CREATE, function (int $companyId) use ($request, $writes, $shifts): JsonResponse {
            abort_unless($request->user()->can('submit_water_factory_shift'), 403, __('water-factory::exceptions.not-allowed'));

            $data = $request->validate([
                'submission_key'         => ['required', 'string', 'max:255'],
                // ShiftService makes its own order. Taking one and ignoring
                // it would leave that order open and the stock used twice
                // once someone completes it.
                'manufacturing_order_id' => ['prohibited'],
                'product_id'             => ['required', 'integer'],
                'produced_on'            => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'shift_name'             => ['required', 'string', Rule::in(CompanySetting::forCompany($companyId)->shiftNames())],
                'good_quantity'          => ['required', 'numeric', 'gt:0', 'max:99999999'],
                'rejected_quantity'      => ['nullable', 'numeric', 'min:0', 'max:99999999'],
                'materials'              => ['required', 'array', 'max:100'],
                'materials.*.product_id' => ['required', 'integer', 'distinct'],
                'materials.*.quantity'   => ['required', 'numeric', 'min:0', 'max:99999999'],
                'film_lot_id'            => ['nullable', 'integer'],
                'downtime_minutes'       => ['nullable', 'integer', 'min:0', 'max:1440'],
                'downtime_reason'        => ['nullable', 'string', 'max:255'],
                'notes'                  => ['nullable', 'string', 'max:2000'],
            ], ['manufacturing_order_id.prohibited' => __('water-factory::api.own-order')]);

            $used = collect($data['materials'])
                ->mapWithKeys(fn (array $row): array => [(int) $row['product_id'] => (float) $row['quantity']])
                ->all();

            try {
                return $writes->run(
                    $request,
                    $companyId,
                    'water-factory.shift',
                    $data,
                    function () use ($companyId, $data, $used, $shifts): int {
                        $this->assertMaterials($companyId, (int) $data['product_id'], $used);

                        $shift = Shift::query()->create([
                            'company_id'           => $companyId,
                            'shift_key'            => Carbon::parse($data['produced_on'])->format('Ymd').'-'.$data['shift_name'],
                            'state'                => ShiftState::DRAFT,
                            'operator_id'          => auth()->id(),
                            'produced_on'          => $data['produced_on'],
                            'shift_name'           => $data['shift_name'],
                            'product_id'           => (int) $data['product_id'],
                            'good_bags'            => $data['good_quantity'],
                            'rejected_sachets'     => $data['rejected_quantity'] ?? 0,
                            'component_quantities' => $used,
                            'film_lot_id'          => $this->ownLot($companyId, $data['film_lot_id'] ?? null),
                            'downtime_minutes'     => $data['downtime_minutes'] ?? 0,
                            'downtime_reason'      => $data['downtime_reason'] ?? null,
                            'notes'                => $data['notes'] ?? null,
                        ]);

                        $submitted = $shifts->submit($shift, $data['submission_key']);

                        // The service answers with an older shift when the key
                        // was used on the web; this body is not that shift.
                        abort_if($submitted->id !== $shift->id, 409, __('support::api.idempotency.conflict'));

                        return $submitted->id;
                    },
                    function (int $id, bool $replayed) use ($companyId): ?JsonResponse {
                        $shift = Shift::query()->where('company_id', $companyId)->with('lot')->find($id);

                        return $shift === null ? null : response()->json(['data' => [
                            'id'             => $shift->id,
                            'submission_key' => $shift->submission_key,
                            'state'          => $shift->state->value,
                            'lot'            => $shift->lot ? ['id' => $shift->lot->id, 'name' => $shift->lot->name] : null,
                        ]], $replayed ? 200 : 201);
                    },
                    key: $data['submission_key'],
                );
            } catch (UniqueConstraintViolationException $exception) {
                // One record per day and shift name (company_id, shift_key).
                throw_unless(str_contains($exception->getMessage(), 'shift_key_unique'), $exception);

                throw ValidationException::withMessages(['shift_name' => __('water-factory::api.shift-exists')]);
            }
        });
    }

    /**
     * Every component must be named, and nothing else. ShiftService uses 0
     * for an unnamed film, packing or label and the plan for the others, and
     * ignores a product outside the bill of materials: each would put a wrong
     * stock figure behind an accepted shift.
     *
     * @param  array<int, float>  $used
     */
    protected function assertMaterials(int $companyId, int $productId, array $used): void
    {
        $bom = $this->boms($companyId)->firstWhere('product_id', $productId);

        if ($bom === null) {
            throw ValidationException::withMessages(['product_id' => __('water-factory::exceptions.needs-bom')]);
        }

        $components = $bom->lines->pluck('product_id')->map(fn ($id): int => (int) $id);

        if (collect(array_keys($used))->diff($components)->isNotEmpty()) {
            throw ValidationException::withMessages(['materials' => __('water-factory::api.material-not-used')]);
        }

        $missing = $bom->lines->reject(fn (BillOfMaterialLine $line): bool => array_key_exists((int) $line->product_id, $used));

        if ($missing->isNotEmpty()) {
            throw ValidationException::withMessages(['materials' => __('water-factory::api.material-missing', [
                'products' => $missing->map(fn (BillOfMaterialLine $line): string => (string) $line->product?->name)->implode(', '),
            ])]);
        }
    }

    protected function ownLot(int $companyId, mixed $lotId): ?int
    {
        if ($lotId === null) {
            return null;
        }

        if (! Lot::query()->where('company_id', $companyId)->whereKey((int) $lotId)->exists()) {
            throw ValidationException::withMessages(['film_lot_id' => __('validation.exists', ['attribute' => 'film_lot_id'])]);
        }

        return (int) $lotId;
    }

    /**
     * The first bill of materials of each product of this company, the one
     * ShiftService::produce() takes.
     *
     * @return Collection<int, BillOfMaterial>
     */
    protected function boms(int $companyId): Collection
    {
        return BillOfMaterial::query()
            ->where('company_id', $companyId)
            ->whereHas('product', fn ($query) => $query->where('company_id', $companyId))
            ->with(['product.uom', 'lines.product', 'lines.uom'])
            ->orderBy('id')
            ->get()
            ->unique('product_id')
            ->values();
    }

    /**
     * @param  Collection<int, BillOfMaterial>  $boms
     * @return array<int, list<array{id: int, name: string}>>
     */
    protected function lotsInStock(int $companyId, Collection $boms): array
    {
        $tracked = $boms->pluck('lines')->flatten()->filter($this->needsLot(...))->pluck('product_id')->unique();

        return ProductQuantity::query()
            ->where('company_id', $companyId)
            ->whereIn('product_id', $tracked)
            ->whereNotNull('lot_id')
            ->where('quantity', '>', 0)
            ->whereHas('location', fn ($query) => $query->where('type', LocationType::INTERNAL)->where('is_scrap', false))
            ->with('lot')
            ->get()
            ->filter(fn (ProductQuantity $stock): bool => $stock->lot !== null)
            ->unique('lot_id')
            ->groupBy('product_id')
            ->map(fn ($stock): array => $stock->map(fn (ProductQuantity $row): array => ['id' => $row->lot->id, 'name' => $row->lot->name])->values()->all())
            ->all();
    }

    protected function needsLot(BillOfMaterialLine $line): bool
    {
        return in_array(
            $line->product?->getRawOriginal('tracking'),
            [ProductTracking::LOT->value, ProductTracking::SERIAL->value],
            true,
        );
    }
}
