<?php

namespace Systems365\WaterFactory\Http\Controllers\API\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\BodyParam;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Header;
use Knuckles\Scribe\Attributes\QueryParam;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\Subgroup;
use Knuckles\Scribe\Attributes\UrlParam;
use Systems365\Inventory\Enums\LotQualityState;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\LotQualityDecision;
use Systems365\Inventory\Services\LotQuality;
use Systems365\Support\Services\IdempotentWrites;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Services\BatchReleaseService;

/**
 * Quality check of a batch from the phone (2026-12-19). Release goes through
 * BatchReleaseService and hold through LotQuality, the only writers of a
 * lot's state; nothing here changes it.
 */
#[Group('Water Factory API Management')]
#[Subgroup('Batches', 'Check a produced batch, then release or hold it')]
#[Authenticated]
class BatchController extends Controller
{
    #[Endpoint('List batches', 'Batches of the company named by X-Company-Id, oldest first. reason is what a person wrote when they last held or rejected the batch, and null when nobody has: a batch held only because it was just produced has none. Only for a person who may release batches.')]
    #[QueryParam('filter[quality_state]', 'string', 'pending (waiting for a check, the default; the same as held), held, released or rejected.', required: false, example: 'pending')]
    #[QueryParam('page', 'int', 'Page number', required: false, example: 1)]
    #[Response(status: 200, description: 'Batches', content: '{"data":[{"lot":{"id":31,"name":"WF-261219-line-morning","product":"Sachet water 500 ml"},"quality_state":"held","reason":null,"produced_at":"2026-12-19T12:40:00+00:00"}],"meta":{"current_page":1,"last_page":1,"per_page":25,"total":1}}')]
    #[Response(status: 403, description: 'Not a QC approver, or the factory is off', content: '{"message": "You cannot do this."}')]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function index(Request $request): JsonResponse
    {
        return $this->inFactory($request, LotQuality::PERMISSION_RELEASE, function (int $companyId) use ($request): JsonResponse {
            $state = $request->validate([
                'filter'               => ['sometimes', 'array'],
                'filter.quality_state' => ['sometimes', 'string', Rule::in(['pending', 'held', 'released', 'rejected'])],
            ])['filter']['quality_state'] ?? 'pending';

            $lots = Lot::query()
                ->with('product')
                ->where('company_id', $companyId)
                ->where('quality_state', $state === 'pending' ? LotQualityState::HELD : LotQualityState::from($state))
                ->orderBy('created_at')
                ->orderBy('id')
                ->paginate(25);

            $reasons = $this->reasons($companyId, $lots->getCollection()->modelKeys());

            return response()->json([
                'data' => array_map(fn (Lot $lot): array => $this->present($lot, $reasons[$lot->id] ?? null), $lots->items()),
                'meta' => [
                    'current_page' => $lots->currentPage(),
                    'last_page'    => $lots->lastPage(),
                    'per_page'     => $lots->perPage(),
                    'total'        => $lots->total(),
                ],
            ]);
        });
    }

    #[Endpoint('One batch and its checklist', 'The checks come from the company\'s own list. All are pass or fail: the company sets no limits for a measured value, so none is sent.')]
    #[UrlParam('lot', 'integer', 'The lot id.', required: true, example: 31)]
    #[Response(status: 200, description: 'Batch', content: '{"data":{"lot":{"id":31,"name":"WF-261219-line-morning","product":"Sachet water 500 ml"},"quality_state":"held","reason":null,"produced_at":"2026-12-19T12:40:00+00:00","checks":[{"id":"seal-test","label":"Seal test","kind":"pass_fail"},{"id":"ph","label":"pH","kind":"pass_fail"}]}}')]
    #[Response(status: 403, description: 'Not a QC approver', content: '{"message": "You cannot do this."}')]
    #[Response(status: 404, description: 'Not in this company', content: '{"message": "Not found."}')]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function show(Request $request, int $lot): JsonResponse
    {
        return $this->inFactory($request, LotQuality::PERMISSION_RELEASE, fn (int $companyId): JsonResponse => $this->answer($companyId, $this->lot($companyId, $lot)));
    }

    #[Endpoint('Release a batch', 'Every check of the company\'s list must be sent and passed; otherwise 422 under errors.results and the batch stays held. Send an Idempotency-Key.')]
    #[UrlParam('lot', 'integer', 'The lot id.', required: true, example: 31)]
    #[Header('Idempotency-Key', '7d5f4c1e-1b1c-4f58-9a0c-6f0c3f1c8b11')]
    #[BodyParam('results', 'object[]', 'One result per check.', required: true, example: [['check_id' => 'seal-test', 'passed' => true, 'value' => 'ok']])]
    #[BodyParam('results[].check_id', 'string', 'The id of the check.', required: true, example: 'seal-test')]
    #[BodyParam('results[].passed', 'boolean', 'Whether it passed.', required: true, example: true)]
    #[BodyParam('results[].value', 'string', 'What was measured, at most 100 characters.', required: false, example: '7.1')]
    #[BodyParam('results[].note', 'string', 'A remark, at most 150 characters.', required: false, example: 'Second sample')]
    #[Response(status: 200, description: 'Released', content: '{"data":{"lot":{"id":31,"name":"WF-261219-line-morning","product":"Sachet water 500 ml"},"quality_state":"released","reason":null,"produced_at":"2026-12-19T12:40:00+00:00","checks":[{"id":"seal-test","label":"Seal test","kind":"pass_fail"}]}}')]
    #[Response(status: 403, description: 'Not a QC approver', content: '{"message": "You cannot do this."}')]
    #[Response(status: 404, description: 'Not in this company', content: '{"message": "Not found."}')]
    #[Response(status: 409, description: 'Key used for another request', content: '{"message": "This Idempotency-Key was already used for a different request."}')]
    #[Response(status: 422, description: 'A check failed, or already decided', content: '{"message": "Not passed: Seal test.", "errors": {"results": ["Not passed: Seal test."]}}')]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function release(Request $request, int $lot, IdempotentWrites $writes, BatchReleaseService $batches): JsonResponse
    {
        return $this->inFactory($request, LotQuality::PERMISSION_RELEASE, function (int $companyId) use ($request, $lot, $writes, $batches): JsonResponse {
            $batch = $this->lot($companyId, $lot);
            $items = CompanySetting::forCompany($companyId)->checklistItems();

            $results = collect($request->validate([
                'results'            => ['required', 'array', 'max:100'],
                'results.*.check_id' => ['required', 'string', 'distinct', Rule::in($items)],
                'results.*.passed'   => ['required', 'boolean'],
                // A number or a text, as the phone's field gives it.
                'results.*.value'    => ['nullable', function (string $attribute, mixed $value, callable $fail): void {
                    if (! is_scalar($value) || mb_strlen((string) $value) > 100) {
                        $fail('validation.max.string')->translate(['max' => 100]);
                    }
                }],
                'results.*.note'     => ['nullable', 'string', 'max:150'],
            ])['results'])
                ->mapWithKeys(fn (array $row): array => [$row['check_id'] => [
                    'passed' => filter_var($row['passed'], FILTER_VALIDATE_BOOLEAN),
                    'value'  => $row['value'] ?? null,
                    'note'   => $row['note'] ?? null,
                ]]);

            return $writes->run(
                $request,
                $companyId,
                'water-factory.release',
                ['lot' => $batch->id, 'results' => $results->all()],
                function () use ($companyId, $batch, $batches, $items, $results): int {
                    $locked = $this->locked($companyId, $batch->id, [LotQualityState::HELD]);
                    $failed = array_filter($items, fn (string $key): bool => ! ($results[$key]['passed'] ?? false));

                    // Named here so the phone can say which; the service
                    // refuses the same batch again by its own check.
                    if ($failed !== []) {
                        throw ValidationException::withMessages(['results' => __('water-factory::api.not-passed', [
                            'checks' => implode(', ', array_map($this->label(...), $failed)),
                        ])]);
                    }

                    $batches->release($locked, $results->map(fn (array $row): array => [
                        'result' => implode(' · ', array_filter([(string) $row['value'], (string) $row['note']], 'strlen')) ?: null,
                        'passed' => $row['passed'],
                    ])->all());

                    return $locked->id;
                },
                fn (int $id): JsonResponse => $this->answer($companyId, $this->lot($companyId, $id)),
            );
        });
    }

    #[Endpoint('Hold a batch', 'Keeps a waiting batch on hold with the reason, or puts a released one back on hold while none of it has left stock. A rejected batch is final. Send an Idempotency-Key.')]
    #[UrlParam('lot', 'integer', 'The lot id.', required: true, example: 31)]
    #[Header('Idempotency-Key', '0e4a4a52-8f0d-4b2d-8a55-0c1f0a6f7e21')]
    #[BodyParam('reason', 'string', 'Why it is held.', required: true, example: 'Seal leaks on two bags')]
    #[Response(status: 200, description: 'On hold', content: '{"data":{"lot":{"id":31,"name":"WF-261219-line-morning","product":"Sachet water 500 ml"},"quality_state":"held","reason":"Seal leaks on two bags","produced_at":"2026-12-19T12:40:00+00:00","checks":[{"id":"seal-test","label":"Seal test","kind":"pass_fail"}]}}')]
    #[Response(status: 403, description: 'Not a QC approver', content: '{"message": "You cannot do this."}')]
    #[Response(status: 404, description: 'Not in this company', content: '{"message": "Not found."}')]
    #[Response(status: 409, description: 'Key used for another request', content: '{"message": "This Idempotency-Key was already used for a different request."}')]
    #[Response(status: 422, description: 'No reason, or some of it already left', content: '{"message": "Give a reason.", "errors": {"reason": ["Give a reason."]}}')]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function hold(Request $request, int $lot, IdempotentWrites $writes, BatchReleaseService $batches, LotQuality $quality): JsonResponse
    {
        return $this->inFactory($request, LotQuality::PERMISSION_RELEASE, function (int $companyId) use ($request, $lot, $writes, $batches, $quality): JsonResponse {
            $batch = $this->lot($companyId, $lot);

            $reason = $request->validate(
                ['reason' => ['required', 'string', 'max:255']],
                ['reason.required' => __('water-factory::exceptions.reason-required')],
            )['reason'];

            return $writes->run(
                $request,
                $companyId,
                'water-factory.hold',
                ['lot' => $batch->id, 'reason' => $reason],
                function () use ($companyId, $batch, $batches, $quality, $reason): int {
                    $locked = $this->locked($companyId, $batch->id, [LotQualityState::HELD, LotQualityState::RELEASED]);

                    $locked->quality_state === LotQualityState::RELEASED
                        ? $batches->holdAgain($locked, $reason)
                        : $quality->hold($locked, $reason);

                    return $locked->id;
                },
                fn (int $id): JsonResponse => $this->answer($companyId, $this->lot($companyId, $id)),
            );
        });
    }

    protected function lot(int $companyId, int $id): Lot
    {
        return Lot::query()->with('product')->where('company_id', $companyId)->findOrFail($id);
    }

    /**
     * Locked before its state is read, so of two approvers deciding at once
     * the second finds the first one's decision and is refused.
     *
     * @param  array<int, LotQualityState>  $allowed
     */
    protected function locked(int $companyId, int $id, array $allowed): Lot
    {
        $lot = Lot::query()->where('company_id', $companyId)->lockForUpdate()->findOrFail($id);

        if (! in_array($lot->quality_state, $allowed, true)) {
            throw ValidationException::withMessages(['lot' => __('water-factory::api.not-waiting')]);
        }

        return $lot;
    }

    protected function answer(int $companyId, Lot $lot): JsonResponse
    {
        return response()->json(['data' => $this->present($lot, $this->reasons($companyId, [$lot->id])[$lot->id] ?? null) + [
            'checks' => array_map(fn (string $key): array => [
                'id'    => $key,
                'label' => $this->label($key),
                'kind'  => 'pass_fail',
            ], CompanySetting::forCompany($companyId)->checklistItems()),
        ]]);
    }

    /**
     * What a person wrote at each batch's newest decision, read in one query
     * for a whole page. Without it the phone cannot tell a batch an approver
     * put on hold from one nobody has checked: both are "held". Production's
     * own marker is not a person's reason, so it is left out.
     *
     * @param  array<int, int>  $lotIds
     * @return array<int, string|null>
     */
    protected function reasons(int $companyId, array $lotIds): array
    {
        return LotQualityDecision::query()
            ->where('company_id', $companyId)
            ->whereIn('lot_id', $lotIds)
            ->orderBy('id')
            ->get(['lot_id', 'reason'])
            ->mapWithKeys(fn (LotQualityDecision $decision): array => [
                $decision->lot_id => $decision->reason === LotQuality::REASON_MANUFACTURED ? null : $decision->reason,
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    protected function present(Lot $lot, ?string $reason): array
    {
        return [
            'lot' => [
                'id'      => $lot->id,
                'name'    => $lot->name,
                'product' => $lot->product?->name,
            ],
            'quality_state' => $lot->quality_state?->value,
            'reason'        => $reason,
            'produced_at'   => $lot->created_at?->toIso8601String(),
        ];
    }

    /** A check the company named itself has no translation: its own words. */
    protected function label(string $key): string
    {
        $line = 'water-factory::checklist.'.$key;

        return trans()->has($line) ? __($line) : $key;
    }
}
