<?php

namespace Systems365\WaterFactory\Http\Controllers\API\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Subgroup;
use Systems365\Security\Models\User;
use Systems365\Support\Services\IdempotentWrites;
use Systems365\WaterFactory\Models\GateCollection;
use Systems365\WaterFactory\Models\GateHandover;
use Systems365\WaterFactory\Services\GateCollections;

/**
 * Security's money and the handover from the phone (plan 13 GF-11, GF-7,
 * D-GF-16). Writes go only through GateCollections, which repeats every
 * check, including who may record for someone else.
 */
#[Group('Water Factory API Management')]
#[Subgroup('Gate money', 'Money security takes at the gate, and the handover')]
#[Authenticated]
class GateMoneyController extends Controller
{
    #[Endpoint('Gate collections', 'mine=1 lists only money the caller holds, with meta.total_held. filter[state]=held|handed_over.')]
    public function index(Request $request): JsonResponse
    {
        return $this->inFactory($request, 'view_any_water_factory_gate::collection', function (int $companyId) use ($request): JsonResponse {
            $mine = $request->boolean('mine');

            // Without the handover right a person sees only their own money.
            $onlyMine = $mine || ! $request->user()->can(GateCollections::PERMISSION_HANDOVER);

            $query = GateCollection::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->when($onlyMine, fn ($q) => $q->where('collected_by_id', $request->user()->id))
                ->when(in_array($request->input('filter.state'), ['held', 'handed_over'], true), fn ($q) => $q->where('state', $request->input('filter.state')));

            $held = (float) (clone $query)->where('state', 'held')->sum('amount');

            $rows = $query->with(['customer', 'collectedBy'])->latest('id')->limit(200)->get();

            return response()->json([
                'data' => $rows->map(fn (GateCollection $row): array => $this->row($row))->values(),
                'meta' => ['total_held' => $this->money($held)],
            ]);
        });
    }

    #[Endpoint('People security money may be recorded for', 'Active members of the company who may hold gate money.')]
    public function securityPeople(Request $request): JsonResponse
    {
        return $this->inFactory($request, GateCollections::PERMISSION_FOR_OTHERS, function (int $companyId): JsonResponse {
            return response()->json(['data' => app(GateCollections::class)->securityPeople($companyId)
                ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name])->values()]);
        });
    }

    #[Endpoint('Record gate money', 'method cash or mobile_money (with reference). collected_by_id or collected_by_name only with the right to record for others. Idempotency-Key header required.')]
    public function store(Request $request, IdempotentWrites $writes): JsonResponse
    {
        return $this->inFactory($request, GateCollections::PERMISSION_RECORD, function (int $companyId) use ($request, $writes): JsonResponse {
            $data = $request->validate([
                'amount'            => ['required', 'numeric', 'gt:0', 'max:999999999'],
                'method'            => ['required', 'in:cash,mobile_money'],
                'reference'         => ['nullable', 'string', 'max:100'],
                'gate_load_id'      => ['nullable', 'integer'],
                'customer_id'       => ['nullable', 'integer'],
                'collected_by_id'   => ['nullable', 'integer'],
                'collected_by_name' => ['nullable', 'string', 'max:255'],
                'collected_at'      => ['nullable', 'date'],
            ]);
            $key = $this->key($request);
            // The phone says mobile_money (§8a); the service stores momo.
            // Passed through as given, every Mobile Money record was refused.
            $service = array_merge($data, [
                'method'       => $data['method'] === 'mobile_money' ? 'momo' : $data['method'],
                'collected_at' => $this->phoneTime($data['collected_at'] ?? null, __('water-factory::api.collected-at-range')),
            ]);

            return $writes->run($request, $companyId, 'water-factory.gate-collection', $data,
                fn (): int => app(GateCollections::class)->record($this->company($companyId), $service, $key)->id,
                function (int $id, bool $replayed) use ($companyId): ?JsonResponse {
                    $row = GateCollection::withoutGlobalScopes()->where('company_id', $companyId)->with(['customer', 'collectedBy'])->find($id);

                    return $row ? response()->json(['data' => $this->row($row), 'warnings' => []], $replayed ? 200 : 201) : null;
                },
                key: $key,
            );
        });
    }

    #[Endpoint('Hand gate money over', 'The office counts held collections; a short count is a money difference. Idempotency-Key header required.')]
    public function handover(Request $request, IdempotentWrites $writes): JsonResponse
    {
        return $this->inFactory($request, GateCollections::PERMISSION_HANDOVER, function (int $companyId) use ($request, $writes): JsonResponse {
            $data = $request->validate([
                'collection_ids'   => ['required', 'array', 'min:1', 'max:200'],
                'collection_ids.*' => ['integer', 'distinct'],
                'counted'          => ['required', 'numeric', 'min:0', 'max:999999999'],
                'journal_id'       => ['required', 'integer'],
            ]);
            $key = $this->key($request);

            return $writes->run($request, $companyId, 'water-factory.gate-handover', $data,
                fn (): int => app(GateCollections::class)->handover($this->company($companyId), $data['collection_ids'], $data['counted'], (int) $data['journal_id'], $key)->id,
                function (int $id, bool $replayed) use ($companyId): ?JsonResponse {
                    $handover = GateHandover::withoutGlobalScopes()->where('company_id', $companyId)->find($id);

                    return $handover ? response()->json(['data' => [
                        'id'         => $handover->id,
                        'recorded'   => $this->money((float) $handover->recorded_total),
                        'counted'    => $this->money((float) $handover->counted_total),
                        'difference' => $this->money(max(0, (float) $handover->recorded_total - (float) $handover->counted_total)),
                    ], 'warnings' => []], $replayed ? 200 : 201) : null;
                },
                key: $key,
            );
        });
    }

    /** @return array<string, mixed> */
    protected function row(GateCollection $row): array
    {
        return [
            'id'                => $row->id,
            'gate_load_id'      => $row->gate_load_id,
            'customer'          => $row->customer ? ['id' => $row->customer->id, 'name' => $row->customer->name] : null,
            'amount'            => $this->money((float) $row->amount),
            'method'            => $row->method === 'momo' ? 'mobile_money' : $row->method,
            'reference'         => $row->reference,
            'state'             => $row->state,
            // The app's names (§8a): own_phone / reported_by_phone.
            'source'            => $row->source === 'own' ? 'own_phone' : 'reported_by_phone',
            'collected_by'      => $row->collectedBy ? ['id' => $row->collectedBy->id, 'name' => $row->collectedBy->name] : null,
            'collected_by_name' => $row->holderName(),
            'collected_at'      => $row->collected_at?->toIso8601String(),
        ];
    }
}
