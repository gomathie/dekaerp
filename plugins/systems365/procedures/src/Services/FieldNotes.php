<?php

namespace Systems365\Procedure\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Systems365\Procedure\Enums\NoteState;
use Systems365\Procedure\Enums\ProcedureState;
use Systems365\Procedure\Models\FieldNote;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Step;
use Systems365\Procedure\Policies\ProcedurePolicy;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;
use Throwable;

/**
 * Field notes (plan 14 Task 7, D-SOP-8): anyone who may read a procedure
 * adds a note to one of its steps (text and at most one photo); its editors
 * see the open notes and either add them to the steps or dismiss them.
 *
 * The one rule for notes. Every method repeats its guards, because the
 * super-admin Gate::before skips policies and a Livewire call can be sent
 * without the page: the company's grant, membership of the procedure's
 * company, then the permission (ProcedurePolicy::view() asked directly for
 * readers, ProceduresAccess::mayEdit() for editors). Records are read past
 * the scopes by key and judged in their own company; a step id is used only
 * after checking it belongs to that very procedure.
 *
 * The body is user text, stored as typed and printed escaped everywhere.
 * Photos go through ProcedureFiles on the private company disk.
 */
class FieldNotes
{
    public const MAX_BODY = 2000;

    /**
     * Notes one person may add per hour, across procedures: a reader is
     * staff, but a script or a stuck button must not fill an editor's list.
     */
    public const PER_HOUR = 30;

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function add(Procedure $procedure, ?Step $step, string $body, ?UploadedFile $photo, User $actor): FieldNote
    {
        $stored = Procedure::withoutGlobalScopes()->whereKey($procedure->getKey())->first();

        if (! $stored) {
            throw ValidationException::withMessages([
                'procedure' => __('procedures::procedures.writer.procedure-not-found'),
            ]);
        }

        $companyId = (int) $stored->company_id;

        ProceduresAccess::ensureEnabled($companyId);

        // A reader may add a note only to what they may read: a published
        // procedure, or (editors) any of their company's procedures.
        if (! app(ProcedurePolicy::class)->view($actor, $stored)) {
            throw new AuthorizationException(__('procedures::checks-and-notes.notes.not-allowed'));
        }

        // An archived procedure is out of use (review L3): an editor may
        // still open it, but nobody is meant to act on it, so a note there
        // would wait for a review that never comes.
        if ($stored->state === ProcedureState::ARCHIVED) {
            throw ValidationException::withMessages([
                'procedure' => __('procedures::checks-and-notes.notes.archived'),
            ]);
        }

        $stepId = null;

        if ($step !== null) {
            // The step must be this procedure's own, re-read by key: an id
            // from the page is only a pointer.
            $stepId = Step::withoutGlobalScopes()
                ->whereKey($step->getKey())
                ->where('procedure_id', $stored->getKey())
                ->where('company_id', $companyId)
                ->value('id');

            if ($stepId === null) {
                throw ValidationException::withMessages([
                    'step' => __('procedures::procedures.writer.step-not-found'),
                ]);
            }
        }

        $body = trim($body);

        if ($body === '' || mb_strlen($body) > self::MAX_BODY) {
            throw ValidationException::withMessages([
                'body' => __('procedures::checks-and-notes.notes.body-length', ['max' => self::MAX_BODY]),
            ]);
        }

        // One call (review L2): RateLimiter::attempt() counts a slot only
        // after the callback returns, so a refused photo or insert, which
        // throws, does not use up one of the person's notes for the hour.
        $note = RateLimiter::attempt(
            'procedures-field-notes:'.$actor->getKey(),
            self::PER_HOUR,
            fn (): FieldNote => $this->store($stored, $stepId, $body, $photo, $actor),
            3600,
        );

        if (! $note instanceof FieldNote) {
            throw ValidationException::withMessages([
                'body' => __('procedures::checks-and-notes.notes.too-many'),
            ]);
        }

        return $note;
    }

    protected function store(Procedure $stored, ?int $stepId, string $body, ?UploadedFile $photo, User $actor): FieldNote
    {
        $companyId = (int) $stored->company_id;

        $path = $photo !== null ? ProcedureFiles::storeNotePhoto($photo, $companyId) : null;

        try {
            return DB::transaction(function () use ($stored, $stepId, $body, $path, $actor): FieldNote {
                $note = new FieldNote(['body' => $body]);

                $note->forceFill([
                    'procedure_id' => $stored->getKey(),
                    'company_id'   => $stored->company_id,
                    'step_id'      => $stepId,
                    'photo_path'   => $path,
                    'author_id'    => $actor->getKey(),
                    'state'        => NoteState::OPEN,
                ])->save();

                return $note;
            });
        } catch (Throwable $exception) {
            // The photo is stored before the row; a refused insert (read-only
            // company, procedure deleted meanwhile) must not leave a file
            // nothing points to.
            if ($path !== null) {
                ProcedureFiles::forgetNotePhoto($companyId, $path);
            }

            throw $exception;
        }
    }

    /**
     * "Add to the steps": the editor folds the note into the procedure (the
     * page then opens the editor). Only an open note.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function markUsed(FieldNote $note, User $actor): FieldNote
    {
        return $this->handle($note, $actor, NoteState::USED);
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function dismiss(FieldNote $note, User $actor): FieldNote
    {
        return $this->handle($note, $actor, NoteState::DISMISSED);
    }

    /**
     * Open notes of a procedure, oldest first, for its editors only; empty
     * for anyone else.
     *
     * @return Collection<int, FieldNote>
     */
    public function openFor(Procedure $procedure, ?User $actor): Collection
    {
        $companyId = (int) $procedure->company_id;

        if (! ProceduresAccess::mayEdit($actor, $companyId)) {
            return new Collection;
        }

        return FieldNote::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('procedure_id', $procedure->getKey())
            ->where('state', NoteState::OPEN->value)
            ->with(['author:id,name'])
            ->orderBy('id')
            ->get();
    }

    /**
     * Open notes in the company, for the Needs attention count. Explicit
     * company filter past the scopes.
     */
    public function openCount(int $companyId): int
    {
        return FieldNote::withoutGlobalScopes()
            ->where('company_id', $companyId > 0 ? $companyId : -1)
            ->where('state', NoteState::OPEN->value)
            ->count();
    }

    /**
     * Who may see a note's photo: an editor of the note's company, or the
     * note's author while they may still read procedures there.
     */
    public static function maySeePhoto(?User $user, FieldNote $note): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        $companyId = (int) $note->company_id;

        if (ProceduresAccess::mayEdit($user, $companyId)) {
            return true;
        }

        return $note->author_id !== null
            && (int) $note->author_id === (int) $user->getKey()
            && ProceduresAccess::mayRead($user, $companyId);
    }

    protected function handle(FieldNote $note, User $actor, NoteState $state): FieldNote
    {
        return DB::transaction(function () use ($note, $actor, $state): FieldNote {
            // Locked and re-read by key: a double click, or two editors at
            // once, handle a note once.
            $stored = FieldNote::withoutGlobalScopes()->whereKey($note->getKey())->lockForUpdate()->first();

            if (! $stored) {
                throw ValidationException::withMessages([
                    'note' => __('procedures::checks-and-notes.notes.not-found'),
                ]);
            }

            $companyId = (int) $stored->company_id;

            ProceduresAccess::ensureEnabled($companyId);

            if (! ProceduresAccess::mayEdit($actor, $companyId)) {
                throw new AuthorizationException(__('procedures::checks-and-notes.notes.not-editor'));
            }

            if (! $stored->isOpen()) {
                throw ValidationException::withMessages([
                    'note' => __('procedures::checks-and-notes.notes.already-handled'),
                ]);
            }

            $stored->forceFill([
                'state'         => $state,
                'handled_by_id' => $actor->getKey(),
                'handled_at'    => now(),
            ])->save();

            return $stored;
        });
    }
}
