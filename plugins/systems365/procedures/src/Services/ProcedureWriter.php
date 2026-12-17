<?php

namespace Systems365\Procedure\Services;

use BackedEnum;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Systems365\Procedure\Enums\Difficulty;
use Systems365\Procedure\Enums\ProcedureState;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Step;
use Systems365\Procedure\Models\Tag;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Product\Models\Product;
use Systems365\Security\Models\User;
use Systems365\Security\Services\TenantRoleResolver;
use Systems365\Support\Services\CompanyWrites;

/**
 * The only writer of a procedure's draft: header, steps, tags and products
 * (plan 14 Task 2, D-SOP-3, D-SOP-5, D-SOP-6).
 *
 * Every guard is repeated here: the super-admin Gate::before skips policies,
 * and a Livewire call or an import can reach this without the screen. Every
 * id in $data is re-read past the global scopes and checked against the
 * company of the procedure's folder. An id from another company is refused
 * with a validation error naming the field, never saved and never dropped
 * silently (Review Focus 1): HiTrace and TRACE365 work in the same trade.
 *
 * It writes the draft columns only. Publishing (Task 4) snapshots them into
 * an immutable version; this service never touches a published version.
 *
 * $data = [
 *   'folder_id' => int, 'title' => string, 'summary' => ?string,
 *   'difficulty' => Difficulty|string, 'minutes' => ?int, 'tools' => ?string,
 *   'safety_note' => ?string, 'owner_id' => ?int (default: the actor),
 *   'check_every_days' => ?int (default 90, 0 = never), 'tags' => string[],
 *   'product_ids' => int[], 'steps' => list<['id' => ?int, 'title' => string,
 *   'body' => ?string, 'command' => ?string, 'photos' => list<array>]>,
 * ]
 */
class ProcedureWriter
{
    public const MAX_STEPS = 200;

    public const MAX_TAGS = 30;

    public const MAX_PRODUCTS = 100;

    public const MAX_PHOTOS_PER_STEP = 6;

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     * @throws AuthorizationException
     */
    public function save(?Procedure $procedure, array $data, User $actor): Procedure
    {
        $folder = $this->folderFor($data['folder_id'] ?? null, $actor);
        $companyId = (int) $folder->company_id;

        $stored = $procedure?->exists ? $this->storedProcedure($procedure) : null;

        // A procedure never changes company: a folder elsewhere would move it
        // (and its history) under another tenant.
        if ($stored && (int) $stored->company_id !== $companyId) {
            throw ValidationException::withMessages([
                'folder_id' => __('procedures::procedures.writer.folder-not-found'),
            ]);
        }

        // The company's grant first: a company without Procedures writes
        // none, whoever acts (a Super Admin included).
        ProceduresAccess::ensureEnabled($companyId);

        // Then the person, in that company. Repeated here because the
        // super-admin Gate::before skips the policy.
        if (! ProceduresAccess::mayEdit($actor, $companyId)) {
            throw new AuthorizationException(__('procedures::procedures.writer.not-allowed'));
        }

        $clean = $this->validated($data);

        $ownerId = $this->ownerFor($clean['owner_id'] ?? (int) $actor->getKey(), $companyId);
        $productIds = $this->productsFor($clean['product_ids'], $companyId);
        $tagNames = $this->tagNames($clean['tags']);

        return DB::transaction(function () use ($stored, $folder, $companyId, $clean, $ownerId, $productIds, $tagNames, $actor): Procedure {
            // The pivot writes below are queries; ask the read-only rule once
            // for the company, as the model save may not fire when only tags
            // or products change.
            CompanyWrites::assertAllowed($companyId);

            $record = $stored
                ? Procedure::withoutGlobalScopes()->whereKey($stored->getKey())->lockForUpdate()->firstOrFail()
                : new Procedure;

            $record->fill([
                'folder_id'        => $folder->getKey(),
                'title'            => $clean['title'],
                'summary'          => $clean['summary'],
                'difficulty'       => $clean['difficulty'],
                'minutes'          => $clean['minutes'],
                'tools'            => $clean['tools'],
                'safety_note'      => $clean['safety_note'],
                'owner_id'         => $ownerId,
                'check_every_days' => $clean['check_every_days'],
            ]);

            // Set by this service, never from the request: the folder decides
            // the company, and a new procedure always starts as a draft.
            $record->forceFill(['company_id' => $companyId]);

            if (! $record->exists) {
                $record->forceFill([
                    'state'      => ProcedureState::DRAFT,
                    'creator_id' => $actor->getKey(),
                ]);
            }

            $record->save();

            $this->saveSteps($record, $clean['steps']);

            $record->tags()->sync($this->tagIds($tagNames, $companyId));
            $record->products()->sync($productIds);

            // Past the scopes: the actor may be working in another of their
            // companies right now, and CompanyScope would hide these rows.
            return $record->load([
                'steps'    => fn ($query) => $query->withoutGlobalScopes(),
                'tags'     => fn ($query) => $query->withoutGlobalScopes(),
                'products' => fn ($query) => $query->withoutGlobalScopes(),
            ]);
        });
    }

    /**
     * The folder, read past the scopes, in a company the actor works in. A
     * folder elsewhere gets the same answer as a missing one, so its
     * existence is not revealed.
     */
    protected function folderFor(mixed $folderId, User $actor): Folder
    {
        $folder = filter_var($folderId, FILTER_VALIDATE_INT) !== false
            ? Folder::withoutGlobalScopes()->whereKey((int) $folderId)->first()
            : null;

        if (! $folder || ! $folder->company_id || ! ProceduresAccess::worksIn($actor, (int) $folder->company_id)) {
            throw ValidationException::withMessages([
                'folder_id' => __('procedures::procedures.writer.folder-not-found'),
            ]);
        }

        return $folder;
    }

    /**
     * The stored row, not the caller's copy: a stale or forged model must not
     * decide which company the procedure belongs to.
     */
    protected function storedProcedure(Procedure $procedure): Procedure
    {
        $stored = Procedure::withoutGlobalScopes()->whereKey($procedure->getKey())->first();

        if (! $stored) {
            throw ValidationException::withMessages([
                'procedure' => __('procedures::procedures.writer.procedure-not-found'),
            ]);
        }

        return $stored;
    }

    /**
     * Shape and lengths. The command is not trimmed: leading spaces can be
     * part of a device command (D-SOP-3).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function validated(array $data): array
    {
        $difficulty = $data['difficulty'] ?? null;

        if ($difficulty instanceof BackedEnum) {
            $data['difficulty'] = $difficulty->value;
        }

        $data['tags'] ??= [];
        $data['product_ids'] ??= [];
        $data['steps'] ??= [];

        Validator::make($data, [
            'title'            => ['required', 'string', 'max:255'],
            'summary'          => ['nullable', 'string', 'max:2000'],
            'difficulty'       => ['required', Rule::enum(Difficulty::class)],
            'minutes'          => ['nullable', 'integer', 'min:0', 'max:10000'],
            'tools'            => ['nullable', 'string', 'max:5000'],
            'safety_note'      => ['nullable', 'string', 'max:5000'],
            'owner_id'         => ['nullable', 'integer'],
            'check_every_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'tags'             => ['array', 'max:'.self::MAX_TAGS],
            'tags.*'           => ['required', 'string', 'max:100'],
            'product_ids'      => ['array', 'max:'.self::MAX_PRODUCTS],
            'product_ids.*'    => ['integer', 'distinct'],
            'steps'            => ['array', 'max:'.self::MAX_STEPS],
            'steps.*'          => ['array'],
            'steps.*.id'       => ['nullable', 'integer'],
            'steps.*.title'    => ['required', 'string', 'max:255'],
            'steps.*.body'     => ['nullable', 'string', 'max:20000'],
            'steps.*.command'  => ['nullable', 'string', 'max:5000'],
            'steps.*.photos'   => ['nullable', 'array', 'max:'.self::MAX_PHOTOS_PER_STEP],
        ])->validate();

        $steps = array_values(array_map(fn (array $step): array => [
            'id'      => isset($step['id']) ? (int) $step['id'] : null,
            'title'   => trim((string) $step['title']),
            'body'    => $step['body'] ?? null,
            'command' => ($step['command'] ?? '') === '' ? null : $step['command'],
            'photos'  => $step['photos'] ?? [],
        ], $data['steps']));

        foreach ($steps as $index => $step) {
            // Photos are stored only through ProcedureFiles (plan 14 Task 3),
            // which checks each path it accepts. Until then a photo is refused,
            // never dropped silently.
            if ($step['photos'] !== []) {
                throw ValidationException::withMessages([
                    "steps.{$index}.photos" => __('procedures::procedures.writer.photos-not-available'),
                ]);
            }
        }

        return [
            'title'            => trim((string) $data['title']),
            'summary'          => $this->nullableText($data['summary'] ?? null),
            'difficulty'       => Difficulty::from((string) $data['difficulty']),
            'minutes'          => isset($data['minutes']) ? (int) $data['minutes'] : null,
            'tools'            => $this->nullableText($data['tools'] ?? null),
            'safety_note'      => $this->nullableText($data['safety_note'] ?? null),
            'owner_id'         => isset($data['owner_id']) ? (int) $data['owner_id'] : null,
            'check_every_days' => isset($data['check_every_days']) ? (int) $data['check_every_days'] : 90,
            'tags'             => array_values($data['tags']),
            'product_ids'      => array_values(array_map('intval', $data['product_ids'])),
            'steps'            => $steps,
        ];
    }

    /**
     * D-SOP-7: the owner is an active member of the procedure's company.
     * Membership, not a role or an administrator's reach: the owner re-checks
     * the procedure, so they must work in that company.
     */
    protected function ownerFor(int $ownerId, int $companyId): int
    {
        $owner = User::withoutGlobalScopes()->whereKey($ownerId)->first();

        $isMember = $owner instanceof User
            && $owner->is_active
            && in_array($companyId, app(TenantRoleResolver::class)->membershipIds($owner), true);

        if (! $isMember) {
            throw ValidationException::withMessages([
                'owner_id' => __('procedures::procedures.writer.owner-not-member'),
            ]);
        }

        return $ownerId;
    }

    /**
     * D-SOP-6: the company's own products or shared ones, never another
     * company's. One foreign or missing id refuses the whole list; it is
     * never quietly left out.
     *
     * @param  array<int, int>  $productIds
     * @return array<int, int>
     */
    protected function productsFor(array $productIds, int $companyId): array
    {
        if ($productIds === []) {
            return [];
        }

        $found = Product::withoutGlobalScopes()
            ->whereIn('id', $productIds)
            ->whereNull('deleted_at')
            ->where(fn ($query) => $query->where('company_id', $companyId)->orWhereNull('company_id'))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if (count(array_diff($productIds, $found)) > 0) {
            throw ValidationException::withMessages([
                'product_ids' => __('procedures::procedures.writer.product-not-allowed'),
            ]);
        }

        return $productIds;
    }

    /**
     * Trimmed and de-duplicated without regard to case, so "Hilux" and
     * "hilux" are one tag.
     *
     * @param  array<int, string>  $names
     * @return array<int, string>
     */
    protected function tagNames(array $names): array
    {
        return collect($names)
            ->map(fn (string $name): string => trim(preg_replace('/\s+/u', ' ', $name) ?? ''))
            ->filter(fn (string $name): bool => $name !== '')
            ->unique(fn (string $name): string => mb_strtolower($name))
            ->values()
            ->all();
    }

    /**
     * Tags of this company only, matched without regard to case; a missing
     * one is created in this company. Another company's tag of the same name
     * is never read (D-SOP-5).
     *
     * @param  array<int, string>  $names
     * @return array<int, int>
     */
    protected function tagIds(array $names, int $companyId): array
    {
        $ids = [];

        foreach ($names as $name) {
            $existing = Tag::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                ->value('id');

            if ($existing) {
                $ids[] = (int) $existing;

                continue;
            }

            $tag = new Tag(['name' => $name]);
            $tag->forceFill(['company_id' => $companyId])->save();

            $ids[] = (int) $tag->getKey();
        }

        return $ids;
    }

    /**
     * Steps in the order given. A step that keeps its id keeps its row, so
     * field notes attached to it stay attached (Task 7); a step left out is
     * removed. A step id of another procedure is refused, never re-parented.
     *
     * @param  list<array{id: ?int, title: string, body: ?string, command: ?string, photos: array}>  $steps
     */
    protected function saveSteps(Procedure $procedure, array $steps): void
    {
        /** @var Collection<int, Step> $existing */
        $existing = Step::withoutGlobalScopes()
            ->where('procedure_id', $procedure->getKey())
            ->get()
            ->keyBy(fn (Step $step): int => (int) $step->getKey());

        $seen = [];

        foreach ($steps as $index => $step) {
            // One row per step: the same id twice would make two steps of one.
            if ($step['id'] !== null && (! $existing->has($step['id']) || isset($seen[$step['id']]))) {
                throw ValidationException::withMessages([
                    "steps.{$index}.id" => __('procedures::procedures.writer.step-not-found'),
                ]);
            }

            if ($step['id'] !== null) {
                $seen[$step['id']] = true;
            }
        }

        $kept = Arr::whereNotNull(array_column($steps, 'id'));

        $removed = $existing->keys()->diff($kept)->all();

        if ($removed !== []) {
            Step::withoutGlobalScopes()
                ->where('procedure_id', $procedure->getKey())
                ->whereIn('id', $removed)
                ->delete();
        }

        foreach ($steps as $index => $step) {
            $row = $step['id'] !== null ? $existing->get($step['id']) : new Step;

            $row->fill([
                'sort'    => $index + 1,
                'title'   => $step['title'],
                'body'    => $step['body'],
                'command' => $step['command'],
            ]);

            $row->forceFill([
                'procedure_id' => $procedure->getKey(),
                'company_id'   => $procedure->company_id,
            ])->save();
        }
    }

    protected function nullableText(mixed $value): ?string
    {
        $text = is_string($value) ? trim($value) : null;

        return $text === '' ? null : $text;
    }
}
