<?php

namespace Systems365\WaterFactory\Http\Controllers\API\V1;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Subgroup;
use Systems365\Inventory\Models\Product;
use Systems365\Security\Models\User;
use Systems365\Security\Services\SeatCapacityService;
use Systems365\Support\Services\IdempotentWrites;
use Systems365\WaterFactory\Enums\ShiftState;
use Systems365\WaterFactory\Models\BagCheck;
use Systems365\WaterFactory\Models\Bagger;
use Systems365\WaterFactory\Models\BaggerLine;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\FactoryDay;
use Systems365\WaterFactory\Models\MaterialIssue;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Services\BaggerRegister;
use Systems365\WaterFactory\Services\MaterialCheck;
use Systems365\WaterFactory\Services\ShiftService;
use Systems365\WaterFactory\Services\StarterCatalog;

/**
 * Shifts in gate mode from the phone (plan 13 §6.1 to §6.3), with the names
 * and shapes of the app's stand-in (agreed 2026-12-22). Every write goes
 * through the web's own service (`MaterialCheck`, `BaggerRegister`,
 * `ShiftService`), which repeats the module, company, permission and part
 * checks; the `Idempotency-Key` is both the claim and the submission key.
 * Every figure comes from the server; the phone never sends a total.
 */
#[Group('Water Factory API Management')]
#[Subgroup('Shifts in gate mode', 'Open a shift, issue materials, bagger lines, waste, submit, bag check')]
#[Authenticated]
class FactoryShiftController extends Controller
{
    /** Who may read a shift: anyone who works on one. */
    private const READ = [MaterialCheck::PERMISSION, 'update_water_factory_shift', 'submit_water_factory_shift'];

    #[Endpoint('Materials to issue', 'Film rolls in the store and the people who may receive materials.')]
    public function materials(Request $request): JsonResponse
    {
        return $this->inFactory($request, MaterialCheck::PERMISSION, function (int $companyId): JsonResponse {
            return response()->json(['data' => [
                'film_lots' => app(MaterialCheck::class)->rolls($companyId, inStore: true),
                'operators' => $this->members($companyId),
            ]]);
        });
    }

    #[Endpoint('Baggers', 'The company\'s active baggers.')]
    public function baggers(Request $request): JsonResponse
    {
        return $this->inFactory($request, 'update_water_factory_shift', function (int $companyId): JsonResponse {
            $rows = Bagger::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->orderBy('name')
                ->get(['id', 'name']);

            return response()->json(['data' => $rows->map(fn (Bagger $bagger): array => ['id' => $bagger->id, 'name' => $bagger->name])->values()]);
        });
    }

    #[Endpoint('A shift', 'Issues, bagger lines, waste and the figures, all worked out by the server.')]
    public function show(Request $request, int $shift): JsonResponse
    {
        return $this->inFactory($request, self::READ, function (int $companyId) use ($shift): JsonResponse {
            return response()->json(['data' => $this->view($this->find($companyId, $shift))]);
        });
    }

    #[Endpoint('Open a shift', 'name is one of the day\'s shift names. One shift per day and name. Idempotency-Key header required.')]
    public function store(Request $request, IdempotentWrites $writes, string $date): JsonResponse
    {
        return $this->inFactory($request, 'create_water_factory_shift', function (int $companyId) use ($request, $writes, $date): JsonResponse {
            $setting = CompanySetting::forCompany($companyId);
            $data = $request->validate(['name' => ['required', 'string', 'in:'.implode(',', $setting->shiftNames())]]);
            $day = $this->date($date);

            // The phone screens exist only for the gate flow's own parts.
            abort_unless($setting->uses('material_check') || $setting->uses('bagger_register'), 422, __('water-factory::exceptions.part-off'));

            // A closed day takes no new shift (its figures are final).
            abort_if(FactoryDay::withoutGlobalScopes()->where('company_id', $companyId)->where('business_date', $day)->exists(), 422, __('water-factory::api.day-closed'));

            return $writes->run($request, $companyId, 'water-factory.shift-open', $data + ['date' => $day],
                fn (): int                                                                        => $this->open($companyId, $day, $data['name'])->id,
                fn (int $id, bool $replayed): JsonResponse                                        => response()->json(['data' => $this->view($this->find($companyId, $id))], $replayed ? 200 : 201),
                key: $this->key($request),
            );
        });
    }

    #[Endpoint('Issue materials', 'operator_id receives them; film_lot_ids are whole rolls; outer_bags in whole bags. Idempotency-Key header required.')]
    public function issue(Request $request, IdempotentWrites $writes, int $shift): JsonResponse
    {
        return $this->inFactory($request, MaterialCheck::PERMISSION, function (int $companyId) use ($request, $writes, $shift): JsonResponse {
            $data = $request->validate([
                'operator_id'    => ['required', 'integer'],
                'film_lot_ids'   => ['nullable', 'array', 'max:50'],
                'film_lot_ids.*' => ['integer', 'distinct'],
                'outer_bags'     => ['nullable', 'integer', 'min:0', 'max:10000000'],
            ]);
            $row = $this->find($companyId, $shift);
            $key = $this->key($request);

            return $writes->run($request, $companyId, 'water-factory.shift-issue', $data + ['shift' => $shift],
                function () use ($row, $data, $companyId, $key): int {
                    $this->receiver($row, $companyId, (int) $data['operator_id']);
                    app(MaterialCheck::class)->issue($row->refresh(), $this->issueLines($row, $data), $key);

                    return $row->id;
                },
                fn (int $id, bool $replayed): JsonResponse => response()->json(['data' => $this->view($this->find($companyId, $id))], $replayed ? 200 : 201),
                key: $key,
            );
        });
    }

    #[Endpoint('Save a bagger line', 'assigned, unused and exchanges in whole bags. Replaces the bagger\'s line on this shift. Idempotency-Key header required.')]
    public function baggerLine(Request $request, IdempotentWrites $writes, int $shift, int $bagger): JsonResponse
    {
        return $this->inFactory($request, 'update_water_factory_shift', function (int $companyId) use ($request, $writes, $shift, $bagger): JsonResponse {
            $data = $request->validate([
                'assigned'  => ['required', 'integer', 'min:1', 'max:10000000'],
                'unused'    => ['nullable', 'integer', 'min:0', 'max:10000000'],
                'exchanges' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            ]);
            $row = $this->find($companyId, $shift);

            return $writes->run($request, $companyId, 'water-factory.shift-bagger', $data + ['shift' => $shift, 'bagger' => $bagger],
                function () use ($row, $bagger, $data): int {
                    app(BaggerRegister::class)->saveLine($row, $bagger, $data['assigned'], $data['unused'] ?? 0, $data['exchanges'] ?? null);

                    return $row->id;
                },
                fn (int $id, bool $replayed): JsonResponse => response()->json(['data' => $this->view($this->find($companyId, $id))]),
                key: $this->key($request),
            );
        });
    }

    #[Endpoint('Packaging waste', 'Spoiled outer bags, counted once, in whole bags. Idempotency-Key header required.')]
    public function waste(Request $request, IdempotentWrites $writes, int $shift): JsonResponse
    {
        return $this->inFactory($request, 'update_water_factory_shift', function (int $companyId) use ($request, $writes, $shift): JsonResponse {
            $data = $request->validate(['waste' => ['required', 'integer', 'min:0', 'max:10000000']]);
            $row = $this->find($companyId, $shift);

            return $writes->run($request, $companyId, 'water-factory.shift-waste', $data + ['shift' => $shift],
                function () use ($row, $data): int {
                    app(BaggerRegister::class)->setWaste($row, $data['waste']);

                    return $row->id;
                },
                fn (int $id, bool $replayed): JsonResponse => response()->json(['data' => $this->view($this->find($companyId, $id))]),
                key: $this->key($request),
            );
        });
    }

    #[Endpoint('Submit a shift', 'Books production once. warnings lists anything to look at (exchanges above the waste). Idempotency-Key header required.')]
    public function submit(Request $request, IdempotentWrites $writes, int $shift): JsonResponse
    {
        return $this->inFactory($request, 'submit_water_factory_shift', function (int $companyId) use ($request, $writes, $shift): JsonResponse {
            $row = $this->find($companyId, $shift);
            $key = $this->key($request);

            // The register is the total (GF-4): nothing to book without a bagger.
            if (CompanySetting::forCompany($companyId)->uses('bagger_register')
                && ! BaggerLine::withoutGlobalScopes()->where('shift_id', $row->id)->exists()) {
                throw ValidationException::withMessages(['lines' => __('water-factory::api.shift-needs-bagger')]);
            }

            return $writes->run($request, $companyId, 'water-factory.shift-submit', ['shift' => $shift],
                fn (): int                                                                   => app(ShiftService::class)->submit($row, $key)->id,
                function (int $id, bool $replayed) use ($companyId): JsonResponse {
                    $row = $this->find($companyId, $id);

                    return response()->json([
                        'data'     => $this->view($row),
                        'warnings' => app(BaggerRegister::class)->exchangesExceedWaste($row) ? [__('water-factory::api.exchanges-above-waste')] : [],
                    ], $replayed ? 200 : 201);
                },
                key: $key,
            );
        });
    }

    #[Endpoint('Bag check', 'outer_bags the office counted back after the shift. A difference goes on the list; nothing is forced to balance. Idempotency-Key header required.')]
    public function returns(Request $request, IdempotentWrites $writes, int $shift): JsonResponse
    {
        return $this->inFactory($request, MaterialCheck::PERMISSION, function (int $companyId) use ($request, $writes, $shift): JsonResponse {
            $data = $request->validate(['outer_bags' => ['required', 'integer', 'min:0', 'max:10000000']]);
            $row = $this->find($companyId, $shift);
            $key = $this->key($request);
            $packing = app(MaterialCheck::class)->packingProduct($row);

            abort_unless($packing, 422, __('water-factory::exceptions.floor-missing'));

            return $writes->run($request, $companyId, 'water-factory.shift-return', $data + ['shift' => $shift],
                function () use ($row, $data, $packing, $key): int {
                    app(MaterialCheck::class)->receiveReturn($row, [['product_id' => $packing, 'quantity' => $data['outer_bags']]], $key);

                    return $row->id;
                },
                fn (int $id, bool $replayed): JsonResponse => response()->json(['data' => $this->view($this->find($companyId, $id))], $replayed ? 200 : 201),
                key: $key,
            );
        });
    }

    /** A draft shift for the company's bag; the register fills its total. */
    protected function open(int $companyId, string $day, string $name): Shift
    {
        $product = Product::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->where('name', StarterCatalog::SACHET)
            ->value('id');

        if (! $product) {
            throw ValidationException::withMessages(['name' => __('water-factory::api.shift-no-product')]);
        }

        try {
            return Shift::query()->forceCreate([
                'company_id'   => $companyId,
                'produced_on'  => $day,
                'shift_name'   => $name,
                'product_id'   => $product,
                'good_bags'    => 0,
                'state'        => ShiftState::DRAFT,
            ]);
        } catch (UniqueConstraintViolationException) {
            // One shift per day and name (company_id, shift_key).
            throw ValidationException::withMessages(['name' => __('water-factory::api.shift-taken')]);
        }
    }

    /**
     * The receiver must be an active member of the company; the shift keeps
     * them as its operator, which is who `MaterialCheck` records as having
     * received the materials.
     */
    protected function receiver(Shift $shift, int $companyId, int $userId): void
    {
        $member = User::query()
            ->whereKey($userId)
            ->whereIn('id', app(SeatCapacityService::class)->activeMembersQuery($companyId)->select('users.id'))
            ->exists();

        if (! $member) {
            throw ValidationException::withMessages(['operator_id' => __('water-factory::exceptions.charge-person')]);
        }

        if ($shift->state === ShiftState::DRAFT && (int) $shift->operator_id !== $userId) {
            $shift->forceFill(['operator_id' => $userId])->save();
        }
    }

    /**
     * @param  array{film_lot_ids?: list<int>|null, outer_bags?: int|null}  $data
     * @return list<array{product_id: int, quantity?: int, lot_id?: int}>
     */
    protected function issueLines(Shift $shift, array $data): array
    {
        $check = app(MaterialCheck::class);
        $lines = [];

        foreach ($data['film_lot_ids'] ?? [] as $lotId) {
            $lines[] = ['product_id' => (int) $check->filmProduct($shift), 'lot_id' => (int) $lotId];
        }

        if ((int) ($data['outer_bags'] ?? 0) > 0) {
            $lines[] = ['product_id' => (int) $check->packingProduct($shift), 'quantity' => (int) $data['outer_bags']];
        }

        return $lines;
    }

    protected function find(int $companyId, int $id): Shift
    {
        return Shift::withoutGlobalScopes()->where('company_id', $companyId)->findOrFail($id);
    }

    /** @return list<array{id: int, name: string}> */
    protected function members(int $companyId): array
    {
        return User::query()
            ->whereIn('id', app(SeatCapacityService::class)->activeMembersQuery($companyId)->select('users.id'))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name])
            ->values()
            ->all();
    }

    protected function date(string $date): string
    {
        $day = $date === 'today' ? now()->startOfDay() : Carbon::parse($date)->startOfDay();

        abort_if($day->gt(now()), 422, __('water-factory::api.day-future'));

        return $day->toDateString();
    }

    /** The stand-in's `shiftView`: every figure from the server's own rules. */
    protected function view(Shift $shift): array
    {
        $check = app(MaterialCheck::class);
        $filmId = $check->filmProduct($shift);
        $packingId = $check->packingProduct($shift);
        $bagCheck = $check->latestBagCheck($shift);

        $issues = MaterialIssue::withoutGlobalScopes()
            ->where('shift_id', $shift->id)
            ->orderBy('id')
            ->get()
            ->groupBy('submission_key')
            ->map(function ($rows) use ($filmId, $packingId): array {
                $first = $rows->first();
                $receiver = $first->received_by_id ? User::query()->find($first->received_by_id, ['id', 'name']) : null;
                $film = $rows->where('product_id', $filmId);

                return [
                    'id'         => $first->id,
                    'operator'   => $receiver ? ['id' => $receiver->id, 'name' => $receiver->name] : null,
                    'film_rolls' => (string) $film->count(),
                    'film_kg'    => number_format((float) $film->sum('quantity'), 1, '.', ''),
                    'outer_bags' => (string) (int) $rows->where('product_id', $packingId)->sum('quantity'),
                    'issued_at'  => $first->created_at?->toIso8601String(),
                ];
            })
            ->values();

        $lines = BaggerLine::withoutGlobalScopes()
            ->where('shift_id', $shift->id)
            ->with(['bagger' => fn ($query) => $query->withoutGlobalScopes()->withTrashed()])
            ->orderBy('id')
            ->get()
            ->map(fn (BaggerLine $line): array => [
                'bagger'    => ['id' => $line->bagger_id, 'name' => $line->bagger?->name],
                'assigned'  => (string) (int) $line->assigned,
                'unused'    => (string) (int) $line->unused_returned,
                'finished'  => (string) (int) $line->finished,
                'exchanges' => $line->exchanged === null ? null : (string) (int) $line->exchanged,
            ])
            ->values();

        $issued = $check->bagsIssued($shift);
        $finished = (float) $shift->good_bags;
        $waste = (float) $shift->packaging_waste;
        $filmKg = $filmId ? (float) MaterialIssue::withoutGlobalScopes()->where('shift_id', $shift->id)->where('product_id', $filmId)->sum('quantity') : 0.0;

        return [
            'id'      => $shift->id,
            'name'    => $shift->shift_name,
            'date'    => $shift->produced_on?->toDateString(),
            'state'   => self::stateOf($shift, $bagCheck !== null),
            'issues'  => $issues,
            'lines'   => $lines,
            'waste'   => $shift->packaging_waste === null ? null : (string) (int) $waste,
            'figures' => [
                'bags_issued'     => (string) (int) $issued,
                'finished'        => (string) (int) $finished,
                'waste'           => (string) (int) $waste,
                'bags_used'       => (string) (int) ($finished + $waste),
                'film_kg'         => number_format($filmKg, 1, '.', ''),
                'expected_return' => (string) (int) $check->expectedReturn($shift),
            ],
            'bag_check' => $bagCheck ? [
                'expected_return' => (string) (int) $bagCheck->expected_return,
                'actual_return'   => (string) (int) $bagCheck->actual_return,
                'difference'      => (string) (int) $bagCheck->variance,
            ] : null,
        ];
    }

    /**
     * open while a draft, submitted after, returned once the bag check is
     * written. One rule for the shift and for the day's list.
     */
    public static function stateOf(Shift $shift, ?bool $checked = null): string
    {
        $checked ??= BagCheck::withoutGlobalScopes()->where('shift_id', $shift->id)->exists();

        return match (true) {
            $shift->state === ShiftState::DRAFT                  => 'open',
            $shift->state === ShiftState::SUBMITTED && $checked  => 'returned',
            default                                              => $shift->state->value,
        };
    }
}
