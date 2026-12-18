<?php

namespace Systems365\Procedure\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Systems365\Procedure\Models\Attachment;
use Systems365\Procedure\Services\ProcedureFiles;
use Systems365\Security\Models\User;

/**
 * Downloads a procedure attachment (plan 14 Task 3, D-SOP-10).
 *
 * The id in the address is only a pointer: the attachment and its procedure
 * are read past the global scopes by key, then judged in their own company,
 * never the session's. Every refusal (no such id, another company, no
 * Procedures in that company, a draft the person may not see, no read
 * permission, a file not yet published) is one 404, so a caller learns
 * nothing about which ids exist. Files are streamed from the private company
 * disk; this route is the only way to them.
 */
class AttachmentController
{
    public function __invoke(Request $request, string $attachment): StreamedResponse
    {
        $user = $request->user('web');

        abort_unless($user instanceof User && ctype_digit($attachment), 404);

        $record = Attachment::withoutGlobalScopes()->whereKey((int) $attachment)->first();

        abort_unless($record instanceof Attachment, 404);

        // One rule with the read page (ProcedureFiles::mayDownload): the
        // procedure's company, ProcedurePolicy::view() asked directly, and a
        // reader only the files of the published version. A file added to
        // the draft stays an editor's until it is published.
        abort_unless(ProcedureFiles::mayDownload($user, $record), 404);

        return ProcedureFiles::downloadResponse($record);
    }
}
