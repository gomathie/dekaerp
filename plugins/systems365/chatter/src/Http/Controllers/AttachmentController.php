<?php

namespace Systems365\Chatter\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Systems365\Chatter\Models\Attachment;
use Systems365\Security\Models\User;

/**
 * Downloads a chatter attachment (UF-049a, upstream #1948).
 *
 * The id in the address is only a pointer: the attachment is read past the
 * scopes by key and judged against its own record
 * (Attachment::mayBeDownloadedBy()). Every refusal (no such id, another
 * company, no right to view the record, a missing file) is one 404, so a
 * caller learns nothing about which ids exist.
 */
class AttachmentController
{
    public function __invoke(Request $request, string $attachment): StreamedResponse
    {
        $user = $request->user('web');

        abort_unless($user instanceof User && ctype_digit($attachment), 404);

        $record = Attachment::withoutGlobalScopes()->whereKey((int) $attachment)->first();

        abort_unless($record instanceof Attachment && $record->mayBeDownloadedBy($user), 404);

        return $record->downloadResponse();
    }
}
