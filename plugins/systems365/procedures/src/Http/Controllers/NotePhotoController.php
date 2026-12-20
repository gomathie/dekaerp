<?php

namespace Systems365\Procedure\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Systems365\Procedure\Models\FieldNote;
use Systems365\Procedure\Services\FieldNotes;
use Systems365\Procedure\Services\ProcedureFiles;
use Systems365\Security\Models\User;

/**
 * Shows a field note's photo (plan 12 Task 7, D-SOP-8).
 *
 * The id is only a pointer: the note is read past the scopes by key and
 * judged in its own company (FieldNotes::maySeePhoto: an editor there, or
 * its author). Every refusal is one 404, as for attachments, so a caller
 * learns nothing about which ids exist. The photo lives on the private
 * company disk; this route is the only way to it.
 */
class NotePhotoController
{
    public function __invoke(Request $request, string $note): StreamedResponse
    {
        $user = $request->user('web');

        abort_unless($user instanceof User && ctype_digit($note), 404);

        $record = FieldNote::withoutGlobalScopes()->whereKey((int) $note)->first();

        abort_unless(
            $record instanceof FieldNote
                && filled($record->photo_path)
                && FieldNotes::maySeePhoto($user, $record),
            404,
        );

        return ProcedureFiles::notePhotoResponse((int) $record->company_id, (string) $record->photo_path);
    }
}
