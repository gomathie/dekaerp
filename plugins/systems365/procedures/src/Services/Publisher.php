<?php

namespace Systems365\Procedure\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Procedure\Enums\ProcedureState;
use Systems365\Procedure\Models\Attachment;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Step;
use Systems365\Procedure\Models\StepPhoto;
use Systems365\Procedure\Models\Version;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyWrites;

/**
 * Publishing and restoring procedures (plan 12 Task 4, D-SOP-4): the only
 * writer of procedures_versions and of a procedure's published state.
 *
 * publish() snapshots the draft into a new immutable Version, numbered one
 * above the highest, and marks the procedure published. restore() copies a
 * version's snapshot back into the draft through ProcedureWriter, so every
 * check on a draft (products, photo paths, step ids) applies to a restore
 * too; the version itself is never edited and the state stays as it is.
 *
 * Every guard is repeated here: the super-admin Gate::before skips
 * policies, and a Livewire call can reach this without the screen. The
 * procedure and the version are re-read past the scopes by key, never
 * trusted from the caller's copy, and judged in their own company.
 */
class Publisher
{
    public const MAX_NOTE = 2000;

    /**
     * @throws ValidationException
     * @throws AuthorizationException
     */
    public function publish(Procedure $procedure, User $actor, ?string $note = null, bool $askReread = false): Version
    {
        $stored = $this->storedProcedure($procedure, $actor);
        $companyId = (int) $stored->company_id;

        // Then the company's grant: a company without Procedures publishes
        // nothing, whoever acts (a Super Admin included).
        ProceduresAccess::ensureEnabled($companyId);

        // Then the person, in the procedure's own company: membership first,
        // then publish_procedure_procedure (D-SOP-14). Editing rights alone
        // do not publish: readers see what a publisher let through.
        if (! ProceduresAccess::mayPublish($actor, $companyId)) {
            throw new AuthorizationException(__('procedures::procedures.publisher.not-allowed'));
        }

        $note = is_string($note) && trim($note) !== '' ? trim($note) : null;

        if ($note !== null && mb_strlen($note) > self::MAX_NOTE) {
            throw ValidationException::withMessages([
                'note' => __('procedures::procedures.publisher.note-too-long', ['max' => self::MAX_NOTE]),
            ]);
        }

        return DB::transaction(function () use ($stored, $companyId, $actor, $note, $askReread): Version {
            // The version insert is a model save, but the read-only rule is
            // asked once up front so a locked company refuses before the lock.
            CompanyWrites::assertAllowed($companyId);

            // One publish at a time per procedure (Review Focus 4): a double
            // click waits here, then numbers after the first. The unique
            // (procedure_id, number) key is the backstop if this is bypassed.
            $locked = Procedure::withoutGlobalScopes()
                ->whereKey($stored->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            // An archived procedure is out of use; it comes back only by an
            // explicit change of state, never by a publish.
            if ($locked->state === ProcedureState::ARCHIVED) {
                throw ValidationException::withMessages([
                    'procedure' => __('procedures::procedures.publisher.archived'),
                ]);
            }

            $snapshot = $this->snapshot($locked);

            // A procedure is steps, not an empty page (plan 12 anti-goals).
            if ($snapshot['steps'] === []) {
                throw ValidationException::withMessages([
                    'steps' => __('procedures::procedures.publisher.no-steps'),
                ]);
            }

            // A double click (Review Focus 4): the second call waited on the
            // lock above and now finds nothing new to publish. It gets the
            // version the first call made, not a copy numbered after it.
            // The same text, the same note and the same re-read request: a
            // double click on the dialog with a note or "ask everyone to read
            // it again" must not reset read confirmations twice (D-SOP-9;
            // review 2026-12-18). Compared strictly, keys sorted on both sides
            // (jsonb stores object keys in its own order): PHP's == takes
            // "1.10" for "1.1" and null for "", which would swallow a real
            // change to a step.
            if ($locked->state === ProcedureState::PUBLISHED) {
                $current = $locked->currentVersion();

                if ($current
                    && $current->note === $note
                    && (bool) $current->asks_reread === $askReread
                    && static::sortedKeys((array) $current->snapshot) === static::sortedKeys($snapshot)) {
                    return $current;
                }
            }

            $number = (int) Version::withoutGlobalScopes()
                ->where('procedure_id', $locked->getKey())
                ->max('number') + 1;

            $now = now();

            $version = new Version;

            $version->forceFill([
                'company_id'      => $companyId,
                'procedure_id'    => $locked->getKey(),
                'number'          => $number,
                'snapshot'        => $snapshot,
                'published_by_id' => $actor->getKey(),
                'published_at'    => $now,
                'note'            => $note,
                'asks_reread'     => $askReread,
            ])->save();

            // Not fillable on the model: only a publish sets them. search_text
            // is the published text Task 6 searches, so it follows the
            // version, never the draft.
            $locked->forceFill([
                'state'        => ProcedureState::PUBLISHED,
                'published_at' => $now,
                'search_text'  => $this->searchText($snapshot),
            ])->save();

            return $version;
        });
    }

    /**
     * Copy a version into the draft. The content comes back (header text,
     * difficulty, tags, products, steps and photos); the procedure's folder,
     * owner and check interval stay as they are now, because they say who
     * looks after it and where it lives, not what it says. A step that still
     * exists keeps its row (field notes stay attached); one removed since is
     * created again. A product or photo the company no longer has is refused
     * by ProcedureWriter naming the field, never dropped silently.
     *
     * @throws ValidationException
     * @throws AuthorizationException
     */
    public function restore(Version $version, User $actor): Procedure
    {
        $stored = Version::withoutGlobalScopes()->whereKey($version->getKey())->first();

        $procedure = $stored
            ? Procedure::withoutGlobalScopes()->whereKey($stored->procedure_id)->first()
            : null;

        // A version is only ever restored into its own procedure, in its own
        // company, by someone who works there; anything else is answered as
        // if it did not exist, so another tenant's version ids reveal nothing.
        if (! $stored || ! $procedure
            || (int) $stored->company_id !== (int) $procedure->company_id
            || ! ProceduresAccess::worksIn($actor, (int) $procedure->company_id)) {
            throw ValidationException::withMessages([
                'version' => __('procedures::procedures.versions.not-found'),
            ]);
        }

        $companyId = (int) $procedure->company_id;

        ProceduresAccess::ensureEnabled($companyId);

        // Restoring rewrites the draft: an editor of that company. Checked
        // here so a refusal names restore, and again inside ProcedureWriter.
        if (! ProceduresAccess::mayEdit($actor, $companyId)) {
            throw new AuthorizationException(__('procedures::procedures.writer.not-allowed'));
        }

        $snapshot = (array) $stored->snapshot;

        $existingStepIds = Step::withoutGlobalScopes()
            ->where('procedure_id', $procedure->getKey())
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->flip();

        $steps = array_map(function (array $step) use ($existingStepIds): array {
            $id = isset($step['id']) ? (int) $step['id'] : null;

            return [
                'id'      => $id !== null && $existingStepIds->has($id) ? $id : null,
                'title'   => (string) ($step['title'] ?? ''),
                'body'    => $step['body'] ?? null,
                'command' => $step['command'] ?? null,
                // Always sent, even empty: the step gets exactly the version's
                // photos, each path checked again for this company.
                'photos'  => array_map(fn (array $photo): array => [
                    'path'    => (string) ($photo['path'] ?? ''),
                    'caption' => $photo['caption'] ?? null,
                ], array_values((array) ($step['photos'] ?? []))),
            ];
        }, array_values((array) ($snapshot['steps'] ?? [])));

        return app(ProcedureWriter::class)->save($procedure, [
            'folder_id'   => $procedure->folder_id,
            'title'       => $snapshot['title'] ?? '',
            'summary'     => $snapshot['summary'] ?? null,
            'difficulty'  => $snapshot['difficulty'] ?? null,
            'minutes'     => $snapshot['minutes'] ?? null,
            'tools'       => $snapshot['tools'] ?? null,
            'safety_note' => $snapshot['safety_note'] ?? null,
            'tags'        => array_values((array) ($snapshot['tags'] ?? [])),
            'product_ids' => array_values((array) ($snapshot['product_ids'] ?? [])),
            'steps'       => $steps,
        ], $actor);
    }

    /**
     * The stored row, not the caller's copy: a stale or forged model must not
     * decide which company is asked. A procedure of a company the actor does
     * not work in gets the same answer as a missing one (as
     * ProcedureWriter::folderFor() does), so its existence is not revealed.
     */
    protected function storedProcedure(Procedure $procedure, User $actor): Procedure
    {
        $stored = $procedure->exists
            ? Procedure::withoutGlobalScopes()->whereKey($procedure->getKey())->first()
            : null;

        if (! $stored || ! ProceduresAccess::worksIn($actor, (int) $stored->company_id)) {
            throw ValidationException::withMessages([
                'procedure' => __('procedures::procedures.writer.procedure-not-found'),
            ]);
        }

        return $stored;
    }

    /**
     * The draft as readers will see it, read past the scopes by the
     * procedure's own keys (the actor may be working in another company).
     *
     * @return array<string, mixed>
     */
    protected function snapshot(Procedure $procedure): array
    {
        $steps = Step::withoutGlobalScopes()
            ->where('procedure_id', $procedure->getKey())
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        $photos = StepPhoto::withoutGlobalScopes()
            ->whereIn('step_id', $steps->modelKeys())
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->groupBy('step_id');

        return [
            'title'       => $procedure->title,
            'summary'     => $procedure->summary,
            'difficulty'  => $procedure->difficulty?->value,
            'minutes'     => $procedure->minutes,
            'tools'       => $procedure->tools,
            'safety_note' => $procedure->safety_note,
            'tags'        => $procedure->tags()->withoutGlobalScopes()->orderBy('name')->pluck('name')->all(),
            // The pivot only: a product's own scopes must not drop a link.
            'product_ids' => $procedure->products()->allRelatedIds()->map(fn ($id): int => (int) $id)->sort()->values()->all(),
            // The files readers may open (ProcedureFiles::mayDownload). Files
            // live on the procedure, not in the version, so without this list
            // a file added while preparing the next version was shown and
            // downloadable at once (review of f057d4b8d).
            'attachment_ids' => Attachment::withoutGlobalScopes()
                ->where('procedure_id', $procedure->getKey())
                ->where('company_id', $procedure->company_id)
                ->orderBy('id')
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all(),
            'steps'       => $steps->map(fn (Step $step): array => [
                'id'      => (int) $step->getKey(),
                'sort'    => (int) $step->sort,
                'title'   => $step->title,
                'body'    => $step->body,
                'command' => $step->command,
                'photos'  => $photos->get($step->getKey(), collect())
                    ->map(fn (StepPhoto $photo): array => [
                        'path'    => $photo->path,
                        'caption' => $photo->caption,
                    ])
                    ->values()
                    ->all(),
            ])->values()->all(),
        ];
    }

    /**
     * The array with every level's keys sorted, so two snapshots can be
     * compared with === whatever order jsonb returned the keys in. Lists keep
     * their order (their keys are already 0..n).
     *
     * @param  array<mixed>  $value
     * @return array<mixed>
     */
    protected static function sortedKeys(array $value): array
    {
        ksort($value);

        return array_map(fn (mixed $item): mixed => is_array($item) ? static::sortedKeys($item) : $item, $value);
    }

    /**
     * Plain text of the published version for search (Task 6). Tags and
     * product names are matched separately there.
     *
     * @param  array<string, mixed>  $snapshot
     */
    protected function searchText(array $snapshot): string
    {
        $parts = [$snapshot['title'], $snapshot['summary'], $snapshot['tools'], $snapshot['safety_note']];

        foreach ($snapshot['steps'] as $step) {
            $parts[] = $step['title'];
            $parts[] = $step['body'];
            $parts[] = $step['command'];
        }

        return implode("\n", array_filter($parts, fn ($part): bool => is_string($part) && trim($part) !== ''));
    }
}
