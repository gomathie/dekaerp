<?php

namespace Systems365\Procedure\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Systems365\Procedure\Models\Attachment;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Policies\ProcedurePolicy;
use Systems365\Procedure\Services\ProcedureFiles;
use Systems365\Security\Models\User;

/**
 * Downloads a procedure attachment (plan 14 Task 3, D-SOP-10).
 *
 * The id in the address is only a pointer: the attachment and its procedure
 * are read past the global scopes by key, then judged in their own company,
 * never the session's. Every refusal (no such id, another company, no
 * Procedures in that company, a draft the person may not see, no read
 * permission) is one 404, so a caller learns nothing about which ids exist.
 */
class AttachmentController
{
    public function __invoke(Request $request, string $attachment): StreamedResponse
    {
        $user = $request->user('web');

        abort_unless($user instanceof User && ctype_digit($attachment), 404);

        $record = Attachment::withoutGlobalScopes()->whereKey((int) $attachment)->first();

        abort_unless($record instanceof Attachment, 404);

        $procedure = Procedure::withoutGlobalScopes()->whereKey($record->procedure_id)->first();

        // Asked of the policy directly, not through Gate: the super-admin
        // Gate::before would skip it. The policy's view rule is the one rule
        // for "may see this procedure": ProceduresAccess::mayRead in the
        // procedure's company (grant, membership, permission), and a draft
        // or archived procedure only for its editors (Review Focus 2).
        abort_unless(
            $procedure instanceof Procedure
                && (int) $procedure->company_id === (int) $record->company_id
                && app(ProcedurePolicy::class)->view($user, $procedure),
            404,
        );

        return ProcedureFiles::downloadResponse($record);
    }
}
