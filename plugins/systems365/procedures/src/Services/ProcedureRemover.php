<?php

namespace Systems365\Procedure\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Procedure\Enums\ProcedureState;
use Systems365\Procedure\Models\Attachment;
use Systems365\Procedure\Models\FieldNote;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\StepPhoto;
use Systems365\Procedure\Models\Version;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyWrites;

/**
 * Deleting a procedure (user, 2026-12-24: "admins should be able to delete
 * procedures"), within D-SOP-14: a procedure that was never published is
 * deleted for good, with its files; one that has a version is archived,
 * because versions are immutable history (the database refuses deleting
 * them) and readers' confirmations point at them. Archived means gone from
 * readers and the library; the history stays for the company.
 *
 * Every guard is repeated here: the super-admin Gate::before skips the
 * policy, and a Livewire call can be forged.
 */
class ProcedureRemover
{
    /**
     * @return 'deleted'|'archived'
     *
     * @throws ValidationException
     * @throws AuthorizationException
     */
    public function remove(Procedure $procedure, User $actor): string
    {
        $stored = $procedure->exists
            ? Procedure::withoutGlobalScopes()->whereKey($procedure->getKey())->first()
            : null;

        // Another company's procedure answers like a missing one, so its
        // existence is not revealed (as Publisher does).
        if (! $stored || ! ProceduresAccess::worksIn($actor, (int) $stored->company_id)) {
            throw ValidationException::withMessages([
                'procedure' => __('procedures::procedures.writer.procedure-not-found'),
            ]);
        }

        $companyId = (int) $stored->company_id;

        ProceduresAccess::ensureEnabled($companyId);

        // delete_procedure_procedure in the procedure's own company: editing
        // rights alone do not remove what others rely on.
        if (! ProceduresAccess::mayDelete($actor, $companyId)) {
            throw new AuthorizationException(__('procedures::procedures.remover.not-allowed'));
        }

        $files = [];

        $outcome = DB::transaction(function () use ($stored, $companyId, &$files): string {
            CompanyWrites::assertAllowed($companyId);

            // A publish waiting on the same row finishes first; then this
            // sees its version and archives instead of deleting.
            $locked = Procedure::withoutGlobalScopes()
                ->whereKey($stored->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $hasVersions = Version::withoutGlobalScopes()
                ->where('procedure_id', $locked->getKey())
                ->exists();

            if ($hasVersions) {
                if ($locked->state !== ProcedureState::ARCHIVED) {
                    Procedure::withoutGlobalScopes()
                        ->whereKey($locked->getKey())
                        ->update(['state' => ProcedureState::ARCHIVED->value, 'updated_at' => now()]);
                }

                return 'archived';
            }

            // Collected before the delete: the rows cascade away with it.
            $files = [
                'photos' => StepPhoto::withoutGlobalScopes()
                    ->whereIn('step_id', $locked->steps()->withoutGlobalScopes()->select('id'))
                    ->pluck('path')->all(),
                'private' => array_merge(
                    Attachment::withoutGlobalScopes()->where('procedure_id', $locked->getKey())->pluck('path')->all(),
                    FieldNote::withoutGlobalScopes()->where('procedure_id', $locked->getKey())->whereNotNull('photo_path')->pluck('photo_path')->all(),
                ),
            ];

            Procedure::withoutGlobalScopes()->whereKey($locked->getKey())->delete();

            return 'deleted';
        });

        // Files go only after the rows are gone for good: a rolled-back
        // delete must not leave a procedure pointing at missing files.
        foreach ($files['photos'] ?? [] as $path) {
            ProcedureFiles::forgetPhoto($companyId, (string) $path);
        }

        foreach ($files['private'] ?? [] as $path) {
            ProcedureFiles::forgetNotePhoto($companyId, (string) $path);
        }

        return $outcome;
    }

    /**
     * Brings an archived procedure back (owner, 2026-12-28: "restore archived
     * procedure"). Only the people who may archive may restore, in the
     * procedure's own company. It returns as published: an archived procedure
     * always has versions (the never-published ones are deleted instead), and
     * readers see its newest version again, unchanged. Nothing is re-published
     * and no version is written, so reads and training confirmations stay
     * valid. Only from archived: any other state is left alone.
     *
     * @throws ValidationException
     * @throws AuthorizationException
     */
    public function restore(Procedure $procedure, User $actor): void
    {
        $stored = $procedure->exists
            ? Procedure::withoutGlobalScopes()->whereKey($procedure->getKey())->first()
            : null;

        if (! $stored || ! ProceduresAccess::worksIn($actor, (int) $stored->company_id)) {
            throw ValidationException::withMessages([
                'procedure' => __('procedures::procedures.writer.procedure-not-found'),
            ]);
        }

        $companyId = (int) $stored->company_id;

        ProceduresAccess::ensureEnabled($companyId);

        if (! ProceduresAccess::mayDelete($actor, $companyId)) {
            throw new AuthorizationException(__('procedures::procedures.remover.not-allowed-restore'));
        }

        DB::transaction(function () use ($stored, $companyId): void {
            CompanyWrites::assertAllowed($companyId);

            $locked = Procedure::withoutGlobalScopes()
                ->whereKey($stored->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->state !== ProcedureState::ARCHIVED) {
                throw ValidationException::withMessages([
                    'procedure' => __('procedures::procedures.remover.not-archived'),
                ]);
            }

            // Published needs a version to show; without one the row would
            // promise readers a page that does not exist.
            if (! Version::withoutGlobalScopes()->where('procedure_id', $locked->getKey())->exists()) {
                throw ValidationException::withMessages([
                    'procedure' => __('procedures::procedures.remover.not-archived'),
                ]);
            }

            Procedure::withoutGlobalScopes()
                ->whereKey($locked->getKey())
                ->update(['state' => ProcedureState::PUBLISHED->value, 'updated_at' => now()]);
        });
    }
}
