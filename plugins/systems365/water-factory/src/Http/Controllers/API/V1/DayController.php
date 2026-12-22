<?php

namespace Systems365\WaterFactory\Http\Controllers\API\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Subgroup;
use Systems365\Security\Models\User;
use Systems365\Security\Services\SeatCapacityService;
use Systems365\Support\Services\IdempotentWrites;
use Systems365\WaterFactory\Enums\DifferenceKind;
use Systems365\WaterFactory\Enums\DifferenceState;
use Systems365\WaterFactory\Enums\ShiftState;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\Difference;
use Systems365\WaterFactory\Models\FactoryDay;
use Systems365\WaterFactory\Models\GateCollection;
use Systems365\WaterFactory\Models\GateHandover;
use Systems365\WaterFactory\Models\GateLoad;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Services\DifferenceDecisions;
use Systems365\WaterFactory\Services\FactoryDays;

/**
 * The factory day and the differences list from the phone (plan 13 GF-11,
 * GF-8, GF-9). Figures come only from `FactoryDays::figures()` or the stored
 * day; decisions only through `DifferenceDecisions`. Online only.
 */
#[Group('Water Factory API Management')]
#[Subgroup('Factory day', 'Close the day and decide differences')]
#[Authenticated]
class DayController extends Controller
{
    #[Endpoint('A factory day', 'today, or a date (Y-m-d). Quantities as strings, in bags.')]
    public function show(Request $request, string $date = 'today'): JsonResponse
    {
        return $this->inFactory($request, 'view_any_water_factory_factory::day', function (int $companyId) use ($date): JsonResponse {
            return response()->json(['data' => $this->day($companyId, $this->date($date))]);
        });
    }

    #[Endpoint('Close a factory day', 'floor_count in whole bags. 201 on close, 200 when already closed (the stored day; a new count never replaces it). Idempotency-Key header required.')]
    public function close(Request $request, IdempotentWrites $writes, string $date): JsonResponse
    {
        return $this->inFactory($request, FactoryDays::PERMISSION_CLOSE, function (int $companyId) use ($request, $writes, $date): JsonResponse {
            $data = $request->validate(['floor_count' => ['required', 'integer', 'min:0', 'max:100000000']]);
            $day = $this->date($date);
            $already = FactoryDay::withoutGlobalScopes()->where('company_id', $companyId)->where('business_date', $day)->exists();

            return $writes->run($request, $companyId, 'water-factory.day-close', $data + ['date' => $day],
                fn (): int                                                                       => app(FactoryDays::class)->close($this->company($companyId), $day, $data['floor_count'])->id,
                fn (int $id, bool $replayed): JsonResponse                                       => response()->json(['data' => $this->day($companyId, $day)], ($replayed || $already) ? 200 : 201),
                key: $this->key($request),
            );
        });
    }

    #[Endpoint('Differences', 'filter[state]=open by default. Quantities and money as strings.')]
    public function differences(Request $request): JsonResponse
    {
        return $this->inFactory($request, 'view_any_water_factory_difference', function (int $companyId) use ($request): JsonResponse {
            $state = $request->input('filter.state', 'open');

            $rows = Difference::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->when(DifferenceState::tryFrom((string) $state), fn ($q, DifferenceState $s) => $q->where('state', $s))
                ->with(['decidedBy', 'chargedUser'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(200)
                ->get();

            return response()->json(['data' => $rows->map(fn (Difference $row): array => $this->differenceRow($row))->values()]);
        });
    }

    #[Endpoint('Decide a difference', 'decision write_off or charge, with a reason. charged_user_id defaults to the row\'s person. Idempotency-Key header required.')]
    public function decide(Request $request, IdempotentWrites $writes, int $difference): JsonResponse
    {
        return $this->inFactory($request, DifferenceDecisions::PERMISSION, function (int $companyId) use ($request, $writes, $difference): JsonResponse {
            $data = $request->validate([
                'decision'        => ['required', 'in:write_off,charge'],
                'reason'          => ['required', 'string', 'max:1000'],
                'charged_user_id' => ['nullable', 'integer'],
            ]);
            $row = Difference::withoutGlobalScopes()->where('company_id', $companyId)->findOrFail($difference);
            $person = $data['charged_user_id'] ?? $this->suggestedPerson($row)['id'] ?? null;

            return $writes->run($request, $companyId, 'water-factory.difference', $data + ['difference' => $difference],
                fn (): int                                                                              => app(DifferenceDecisions::class)->decide($row, $data['decision'], $data['reason'], $data['decision'] === 'charge' ? $person : null)->id,
                function (int $id, bool $replayed) use ($companyId): ?JsonResponse {
                    $row = Difference::withoutGlobalScopes()->where('company_id', $companyId)->with(['decidedBy', 'chargedUser'])->find($id);

                    return $row ? response()->json(['data' => $this->differenceRow($row)], $replayed ? 200 : 201) : null;
                },
                key: $this->key($request),
            );
        });
    }

    #[Endpoint('Undo a difference decision', 'reason required. The decision\'s entry gets its mirror, the count is reversed and the difference is open again. Idempotency-Key header required.')]
    public function undo(Request $request, IdempotentWrites $writes, int $difference): JsonResponse
    {
        return $this->inFactory($request, DifferenceDecisions::PERMISSION, function (int $companyId) use ($request, $writes, $difference): JsonResponse {
            $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
            $row = Difference::withoutGlobalScopes()->where('company_id', $companyId)->findOrFail($difference);

            return $writes->run($request, $companyId, 'water-factory.difference-undo', $data + ['difference' => $difference],
                fn (): int                                                                                   => app(DifferenceDecisions::class)->undo($row, $data['reason'])->id,
                fn (int $id, bool $replayed): ?JsonResponse                                                  => $this->differenceResponse($companyId, $id, $replayed),
                key: $this->key($request),
            );
        });
    }

    #[Endpoint('Edit a difference decision', 'Same body as decide. Undoes and decides again in one step; a refused new decision keeps the old one. Idempotency-Key header required.')]
    public function change(Request $request, IdempotentWrites $writes, int $difference): JsonResponse
    {
        return $this->inFactory($request, DifferenceDecisions::PERMISSION, function (int $companyId) use ($request, $writes, $difference): JsonResponse {
            $data = $request->validate([
                'decision'        => ['required', 'in:write_off,charge'],
                'reason'          => ['required', 'string', 'max:1000'],
                'charged_user_id' => ['nullable', 'integer'],
            ]);
            $row = Difference::withoutGlobalScopes()->where('company_id', $companyId)->findOrFail($difference);
            $person = $data['charged_user_id'] ?? $this->suggestedPerson($row)['id'] ?? null;

            return $writes->run($request, $companyId, 'water-factory.difference-change', $data + ['difference' => $difference],
                fn (): int                                                                                     => app(DifferenceDecisions::class)->change($row, $data['decision'], $data['reason'], $data['decision'] === 'charge' ? $person : null)->id,
                fn (int $id, bool $replayed): ?JsonResponse                                                    => $this->differenceResponse($companyId, $id, $replayed),
                key: $this->key($request),
            );
        });
    }

    protected function differenceResponse(int $companyId, int $id, bool $replayed): ?JsonResponse
    {
        $row = Difference::withoutGlobalScopes()->where('company_id', $companyId)->with(['decidedBy', 'chargedUser'])->find($id);

        return $row ? response()->json(['data' => $this->differenceRow($row)], $replayed ? 200 : 201) : null;
    }

    #[Endpoint('People a difference may be charged to', 'Active members of the company.')]
    public function people(Request $request): JsonResponse
    {
        return $this->inFactory($request, DifferenceDecisions::PERMISSION, function (int $companyId): JsonResponse {
            $people = User::query()
                ->whereIn('id', app(SeatCapacityService::class)->activeMembersQuery($companyId)->select('users.id'))
                ->orderBy('name')
                ->get(['id', 'name']);

            return response()->json(['data' => $people->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name])->values()]);
        });
    }

    /** @return array<string, mixed> */
    protected function day(int $companyId, string $date): array
    {
        $company = $this->company($companyId);
        $stored = FactoryDay::withoutGlobalScopes()->where('company_id', $companyId)->where('business_date', $date)->first();
        $figures = app(FactoryDays::class)->figures($company, $date);
        $loads = GateLoad::withoutGlobalScopes()->where('company_id', $companyId)->whereDate('business_date', $date);
        $trucksOn = CompanySetting::forCompany($companyId)->uses('truck_deliveries');

        // A closed day answers what it closed with, never a recomputed figure.
        $value = fn (string $key): string => (string) (int) round($stored ? (float) $stored->{$key} : (float) $figures[$key]);

        return [
            'date'                   => $date,
            'state'                  => $stored ? 'closed' : 'open',
            'uom'                    => 'bags',
            'opening'                => $value('opening'),
            'produced'               => $value('produced'),
            'loaded_with_invoice'    => (string) (int) (clone $loads)->where('invoice_state', '!=', 'waiting')->sum('quantity'),
            'loaded_without_invoice' => (string) (int) (clone $loads)->where('invoice_state', 'waiting')->sum('quantity'),
            'truck_loads'            => $trucksOn ? $value('loaded_trucks') : null,
            'expected_closing'       => $value('expected'),
            'floor_count'            => $stored ? (string) (int) $stored->floor_count : null,
            'difference'             => $stored ? (string) (int) round((float) $stored->variance) : null,
            'open_shifts'            => Shift::withoutGlobalScopes()->where('company_id', $companyId)->whereDate('produced_on', $date)->where('state', ShiftState::DRAFT)
                ->get(['id', 'shift_name'])->map(fn (Shift $s): array => ['id' => $s->id, 'name' => $s->shift_name])->values()->all(),
            'waiting_for_invoice'    => GateLoad::withoutGlobalScopes()->where('company_id', $companyId)->where('invoice_state', 'waiting')->count(),
            // The phone's Shifts screen lists the day's shifts and offers the
            // names still free (app agent, 2026-12-22). Same states as the
            // shift endpoints answer.
            'shifts'                 => Shift::withoutGlobalScopes()->where('company_id', $companyId)->whereDate('produced_on', $date)->orderBy('id')
                ->get(['id', 'shift_name', 'state'])->map(fn (Shift $s): array => [
                    'id'    => $s->id,
                    'name'  => $s->shift_name,
                    'state' => FactoryShiftController::stateOf($s),
                ])->values()->all(),
            'shift_names'            => CompanySetting::forCompany($companyId)->shiftNames(),
        ];
    }

    /** @return array<string, mixed> */
    protected function differenceRow(Difference $row): array
    {
        $money = $row->kind === DifferenceKind::MONEY_SHORT;

        return [
            'id'            => $row->id,
            'kind'          => $row->kind->value,
            'quantity'      => $money ? null : (string) (int) round((float) $row->quantity),
            'uom'           => $money ? null : 'bags',
            'amount'        => $money ? $this->money((float) $row->amount) : null,
            'currency'      => $money ? $row->currency_id : null,
            'date'          => $row->created_at?->toDateString(),
            'source'        => __('water-factory::api.difference-source.'.class_basename($row->source_type)),
            'person'        => $this->suggestedPerson($row),
            'after_closing' => false,
            'state'         => $row->state->value,
            'decided_by'    => $row->decidedBy ? ['id' => $row->decidedBy->id, 'name' => $row->decidedBy->name] : null,
            'decided_at'    => $row->decided_at?->toIso8601String(),
            'reason'        => $row->decision_reason,
            'charged_to'    => $row->chargedUser ? ['id' => $row->chargedUser->id, 'name' => $row->chargedUser->name] : null,
        ];
    }

    /**
     * The money holder for a money shortage (one person across the handover);
     * nobody for bags and water.
     *
     * @return array{id: int, name: string}|null
     */
    protected function suggestedPerson(Difference $row): ?array
    {
        if ($row->kind !== DifferenceKind::MONEY_SHORT || $row->source_type !== GateHandover::class) {
            return null;
        }

        $holders = GateCollection::withoutGlobalScopes()
            ->where('company_id', $row->company_id)
            ->where('handover_id', $row->source_id)
            ->whereNotNull('collected_by_id')
            ->distinct()
            ->pluck('collected_by_id');

        if ($holders->count() !== 1) {
            return null;
        }

        $user = User::query()->find($holders->first());

        return $user ? ['id' => $user->id, 'name' => $user->name] : null;
    }

    protected function date(string $value): string
    {
        if ($value === 'today') {
            return now()->toDateString();
        }

        abort_unless(preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1, 404);

        return Carbon::createFromFormat('Y-m-d', $value)->toDateString();
    }
}
