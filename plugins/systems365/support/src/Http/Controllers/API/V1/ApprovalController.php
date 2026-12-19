<?php

namespace Systems365\Support\Http\Controllers\API\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\BodyParam;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Header;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\Subgroup;
use Knuckles\Scribe\Attributes\UrlParam;
use Systems365\Support\Services\ApprovalInbox;
use Systems365\Support\Services\IdempotentWrites;
use Systems365\Support\Support\WebSession;

/**
 * Yes or no from the phone (2026-12-19). Each type goes through the approval
 * service its module already uses on the web; nothing is decided here.
 */
#[Group('Support API Management')]
#[Subgroup('Approvals', 'What is waiting for the signed-in person\'s decision')]
#[Authenticated]
class ApprovalController extends Controller
{
    #[Endpoint('What waits for me', 'The records this person may decide in the company named by X-Company-Id, oldest first, at most 100 of each type. Types: vehicle_booking, purchase_order, expense (a Logistics expense). actions says which decisions are possible from here.')]
    #[Response(status: 200, description: 'Waiting records', content: '{"data":[{"id":12,"type":"purchase_order","title":"PO-260012","requested_by":"Ama Mensah","requested_at":"2026-12-19T08:15:00+00:00","amount":"4500.00","currency":"GHS","summary":"Accra Packaging Ltd","state":"waiting","actions":["approve","refuse"]}]}')]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $companyId = (int) current_company_id();

        return WebSession::during($user, fn (): JsonResponse => response()->json([
            'data' => collect(ApprovalInbox::for($user, $companyId))
                ->flatMap(fn ($handler, string $type): array => array_map(
                    fn (array $item): array => ['id' => $item['id'], 'type' => $type] + $item,
                    $handler->waiting($user, $companyId),
                ))
                ->sortBy('requested_at')
                ->values()
                ->all(),
        ]));
    }

    #[Endpoint('Decide', 'Approve or refuse one record. A reason is required to refuse. Send an Idempotency-Key: the same key and body answers with the same record and decides nothing twice; another body answers 409.')]
    #[UrlParam('type', 'string', 'The type of the record.', required: true, example: 'purchase_order')]
    #[UrlParam('id', 'integer', 'The id of the record.', required: true, example: 12)]
    #[Header('Idempotency-Key', 'b0c1f7de-3f0e-4a53-9a7e-2a3f0f7f2f10')]
    #[BodyParam('decision', 'string', 'approve or refuse.', required: true, example: 'refuse')]
    #[BodyParam('reason', 'string', 'Why. Required to refuse.', required: false, example: 'Over budget this month')]
    #[Response(status: 200, description: 'Decided', content: '{"data":{"id":12,"type":"purchase_order","title":"PO-260012","requested_by":"Ama Mensah","requested_at":"2026-12-19T08:15:00+00:00","amount":"4500.00","currency":"GHS","summary":"Accra Packaging Ltd","state":"refused","actions":[]}}')]
    #[Response(status: 403, description: 'May not decide this type', content: '{"message": "This action is unauthorized."}')]
    #[Response(status: 404, description: 'Not in this company', content: '{"message": "Not found."}')]
    #[Response(status: 409, description: 'Key used for another request', content: '{"message": "This Idempotency-Key was already used for a different request."}')]
    #[Response(status: 422, description: 'Already decided, or no reason', content: '{"message": "This is not waiting for a decision any more.", "errors": {"decision": ["This is not waiting for a decision any more."]}}')]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function decide(Request $request, string $type, int $id, IdempotentWrites $writes): JsonResponse
    {
        $user = $request->user();
        $companyId = (int) current_company_id();

        return WebSession::during($user, function () use ($request, $type, $id, $writes, $user, $companyId): JsonResponse {
            $handler = ApprovalInbox::find($type);

            abort_if($handler === null, 404);
            abort_unless(ApprovalInbox::allows($user, $companyId, $type), 403, __('support::api.approvals.not-allowed'));
            // Before validation: a stranger's id says nothing about itself.
            abort_if($handler->item($user, $companyId, $id) === null, 404);

            $data = $request->validate([
                'decision' => ['required', 'string', Rule::in(['approve', 'refuse'])],
                'reason'   => ['nullable', 'required_if:decision,refuse', 'string', 'max:2000'],
            ], ['reason.required_if' => __('support::api.approvals.reason-required')]);

            return $writes->run(
                $request,
                $companyId,
                'approval',
                ['type' => $type, 'id' => $id, 'decision' => $data['decision'], 'reason' => $data['reason'] ?? null],
                function () use ($handler, $data, $user, $companyId, $id): int {
                    $data['decision'] === 'approve'
                        ? $handler->approve($user, $companyId, $id)
                        : $handler->refuse($user, $companyId, $id, trim($data['reason']));

                    return $id;
                },
                function () use ($handler, $user, $companyId, $id, $type): ?JsonResponse {
                    $item = $handler->item($user, $companyId, $id);

                    return $item === null ? null : response()->json(['data' => ['id' => $id, 'type' => $type] + $item]);
                },
            );
        });
    }
}
