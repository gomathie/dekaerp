<?php

namespace Systems365\Procedure\Services;

use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Procedure\Enums\ProcedureState;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Read;
use Systems365\Procedure\Models\Track;
use Systems365\Procedure\Models\TrackAssignee;
use Systems365\Procedure\Models\TrackItem;
use Systems365\Procedure\Models\Version;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;
use Systems365\Security\Services\TenantRoleResolver;

/**
 * Training tracks and reads (plan 14 Task 8, D-SOP-9). The one rule for
 * who a track is for, what counts as read and how far someone has got.
 *
 * Every write repeats its guards, because the super-admin Gate::before
 * skips policies and a Livewire call can be sent without the page: the
 * company's grant, then membership, then the permission
 * (ProceduresAccess::mayManageTracks for tracks, mayRead for a read).
 * Records are read past the scopes and filtered by the track's or the
 * procedure's company explicitly. Every id in a request (procedure, role,
 * person) is checked against that company; one foreign id refuses the
 * whole save, it is never dropped.
 *
 * Who a track is for: people named on it, and people holding a named role.
 * A role is global (permission.teams = false), so a role reaches only
 * members of the track's company: membership decides, never the role.
 *
 * What counts as read: a read of the newest version that asked everyone to
 * read again, or of any later version. With no such version, any read.
 */
class Training
{
    public const MAX_PROCEDURES = 100;

    public const MAX_ASSIGNEES = 200;

    /**
     * Create or change a track. `procedure_ids` is the order.
     *
     * @param  array{name?: string, description?: ?string, procedure_ids?: array<int, int>, role_ids?: array<int, int>, user_ids?: array<int, int>}  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function save(?Track $track, array $data, User $actor, ?int $companyId = null): Track
    {
        $stored = $track?->exists
            ? Track::withoutGlobalScopes()->whereKey($track->getKey())->first()
            : null;

        if ($track?->exists && ! $stored) {
            throw ValidationException::withMessages(['name' => __('procedures::training.errors.track-not-found')]);
        }

        $companyId = $stored ? (int) $stored->company_id : (int) ($companyId ?? ProceduresAccess::currentCompanyId());

        ProceduresAccess::ensureEnabled($companyId);

        if (! ProceduresAccess::mayManageTracks($actor, $companyId)) {
            throw new AuthorizationException(__('procedures::training.errors.not-allowed'));
        }

        $name = trim((string) ($data['name'] ?? ''));
        $description = filled($data['description'] ?? null) ? trim((string) $data['description']) : null;

        if ($name === '' || mb_strlen($name) > 255) {
            throw ValidationException::withMessages(['name' => __('procedures::training.errors.name')]);
        }

        if ($description !== null && mb_strlen($description) > 2000) {
            throw ValidationException::withMessages(['description' => __('procedures::training.errors.description')]);
        }

        $procedureIds = $this->procedureIdsFor((array) ($data['procedure_ids'] ?? []), $companyId, $stored ? $this->itemIds($stored) : []);
        $roleIds = $this->roleIdsFor((array) ($data['role_ids'] ?? []), $companyId);
        $userIds = $this->userIdsFor((array) ($data['user_ids'] ?? []), $companyId);

        return DB::transaction(function () use ($stored, $companyId, $name, $description, $procedureIds, $roleIds, $userIds, $actor): Track {
            if ($stored) {
                $record = Track::withoutGlobalScopes()->whereKey($stored->getKey())->lockForUpdate()->firstOrFail();
            } else {
                $record = new Track;
                $record->forceFill(['company_id' => $companyId, 'creator_id' => $actor->getKey()]);
            }

            $record->fill(['name' => $name, 'description' => $description])->save();

            // Replaced whole, through the models so each row takes the
            // track's company and passes the read-only guard.
            TrackItem::withoutGlobalScopes()->where('track_id', $record->getKey())->get()->each->delete();
            TrackAssignee::withoutGlobalScopes()->where('track_id', $record->getKey())->get()->each->delete();

            foreach ($procedureIds as $sort => $procedureId) {
                (new TrackItem)->forceFill([
                    'track_id'     => $record->getKey(),
                    'company_id'   => $companyId,
                    'procedure_id' => $procedureId,
                    'sort'         => $sort,
                ])->save();
            }

            foreach ($roleIds as $roleId) {
                (new TrackAssignee)->forceFill(['track_id' => $record->getKey(), 'company_id' => $companyId, 'role_id' => $roleId])->save();
            }

            foreach ($userIds as $userId) {
                (new TrackAssignee)->forceFill(['track_id' => $record->getKey(), 'company_id' => $companyId, 'user_id' => $userId])->save();
            }

            return $record;
        });
    }

    /**
     * @throws AuthorizationException
     */
    public function delete(Track $track, User $actor): void
    {
        $stored = Track::withoutGlobalScopes()->whereKey($track->getKey())->first();

        if (! $stored) {
            return;
        }

        ProceduresAccess::ensureEnabled((int) $stored->company_id);

        if (! ProceduresAccess::mayManageTracks($actor, (int) $stored->company_id)) {
            throw new AuthorizationException(__('procedures::training.errors.not-allowed'));
        }

        // A model delete, so the read-only guard runs; items and assignees
        // go with it (foreign keys cascade). Reads stay: they belong to the
        // person and the procedure, not to the track.
        $stored->delete();
    }

    /**
     * "I have read this": stored against the newest published version, once
     * per person and version. Only for someone who may read the procedure
     * and has it in one of their tracks.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function confirmRead(Procedure $procedure, User $actor): Read
    {
        return DB::transaction(function () use ($procedure, $actor): Read {
            // Locked: two clicks at once store one read (the unique key is the
            // backstop, and an insert refused inside a PostgreSQL transaction
            // could not be recovered from).
            $stored = Procedure::withoutGlobalScopes()->whereKey($procedure->getKey())->lockForUpdate()->first();

            if (! $stored) {
                throw ValidationException::withMessages(['procedure' => __('procedures::procedures.writer.procedure-not-found')]);
            }

            $companyId = (int) $stored->company_id;

            ProceduresAccess::ensureEnabled($companyId);

            if (! ProceduresAccess::mayRead($actor, $companyId) || $stored->state !== ProcedureState::PUBLISHED) {
                throw new AuthorizationException(__('procedures::training.errors.not-in-track'));
            }

            if (! $this->isAssigned($actor, $stored)) {
                throw new AuthorizationException(__('procedures::training.errors.not-in-track'));
            }

            $version = $stored->currentVersion();

            if (! $version instanceof Version) {
                throw ValidationException::withMessages(['procedure' => __('procedures::training.errors.not-in-track')]);
            }

            $existing = Read::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('user_id', $actor->getKey())
                ->where('procedure_id', $stored->getKey())
                ->where('version_number', $version->number)
                ->first();

            if ($existing) {
                return $existing;
            }

            $read = new Read;
            $read->forceFill([
                'procedure_id'   => $stored->getKey(),
                'company_id'     => $companyId,
                'user_id'        => $actor->getKey(),
                'version_number' => $version->number,
                'read_at'        => now(),
            ])->save();

            return $read;
        });
    }

    public function hasRead(User $user, Procedure $procedure): bool
    {
        return $this->readStatus($user, [(int) $procedure->getKey()], (int) $procedure->company_id)[(int) $procedure->getKey()]['read'] ?? false;
    }

    /**
     * How far a person is in a track: published procedures only (a draft
     * or archived one is not counted), in the track's order.
     *
     * @return array{done: int, total: int, next: ?Procedure}
     */
    public function progress(Track $track, User $user): array
    {
        $procedures = $this->procedures($track);
        $status = $this->readStatus($user, $procedures->modelKeys(), (int) $track->company_id);

        $done = 0;
        $next = null;

        foreach ($procedures as $procedure) {
            if ($status[$procedure->getKey()]['read'] ?? false) {
                $done++;
            } else {
                $next ??= $procedure;
            }
        }

        return ['done' => $done, 'total' => $procedures->count(), 'next' => $next];
    }

    /**
     * Everyone the track is for, with their progress. Only for someone who
     * may manage tracks in the track's company: it names other people.
     *
     * @return list<array{user: User, done: int, total: int, started_at: ?CarbonInterface}>
     *
     * @throws AuthorizationException
     */
    public function teamProgress(Track $track, User $actor): array
    {
        $companyId = (int) $track->company_id;

        if (! ProceduresAccess::mayManageTracks($actor, $companyId)) {
            throw new AuthorizationException(__('procedures::training.errors.not-allowed'));
        }

        $procedures = $this->procedures($track);
        $rows = [];

        foreach ($this->assignedUsers($track) as $user) {
            $status = $this->readStatus($user, $procedures->modelKeys(), $companyId);
            $done = collect($status)->where('read', true)->count();
            $started = collect($status)->pluck('first_read_at')->filter()->min();

            $rows[] = [
                'user'       => $user,
                'done'       => $done,
                'total'      => $procedures->count(),
                'started_at' => $started ? Carbon::parse($started) : null,
            ];
        }

        return $rows;
    }

    /**
     * How many people a track is for (active members, named or by role).
     * Only for someone who may manage tracks there.
     */
    public function assignedCount(Track $track, User $actor): int
    {
        if (! ProceduresAccess::mayManageTracks($actor, (int) $track->company_id)) {
            return 0;
        }

        return $this->assignedUsers($track)->count();
    }

    /**
     * The tracks of a company that are for this person: named on it, or
     * holding a named role, and a reader of that company.
     *
     * @return Collection<int, Track>
     */
    public function tracksFor(User $user, int $companyId): Collection
    {
        if (! ProceduresAccess::mayRead($user, $companyId)) {
            return new Collection;
        }

        $roleIds = $this->roleIdsOf($user, $companyId);

        return Track::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereIn('id', TrackAssignee::withoutGlobalScopes()
                ->select('track_id')
                ->where('company_id', $companyId)
                ->where(fn ($query) => $query
                    ->where('user_id', $user->getKey())
                    ->when($roleIds !== [], fn ($inner) => $inner->orWhereIn('role_id', $roleIds))))
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }

    public function isAssigned(User $user, Procedure $procedure): bool
    {
        $trackIds = $this->tracksFor($user, (int) $procedure->company_id)->modelKeys();

        return $trackIds !== [] && TrackItem::withoutGlobalScopes()
            ->whereIn('track_id', $trackIds)
            ->where('procedure_id', $procedure->getKey())
            ->exists();
    }

    /**
     * Roles a track of this company may name: roles someone in the company
     * holds there (a tenant role) or globally. As id => name, for the form.
     *
     * @return array<int, string>
     */
    public function roleOptions(int $companyId): array
    {
        $memberIds = DB::table('user_allowed_companies')->where('company_id', $companyId)->select('user_id');

        $tenant = DB::table('company_membership_roles')->where('company_id', $companyId)->pluck('role_id');
        $global = DB::table('model_has_roles')
            ->where('model_type', (new User)->getMorphClass())
            ->whereIn('model_id', $memberIds)
            ->pluck('role_id');

        $ids = $tenant->merge($global)->map(fn ($id): int => (int) $id)->unique()->all();

        return $ids === [] ? [] : DB::table('roles')->whereIn('id', $ids)->orderBy('name')->pluck('name', 'id')->all();
    }

    /**
     * Active members of the company, as id => name, for the form.
     *
     * @return array<int, string>
     */
    public function memberOptions(int $companyId): array
    {
        return User::withoutGlobalScopes()
            ->where('is_active', true)
            ->whereIn('id', DB::table('user_allowed_companies')->where('company_id', $companyId)->select('user_id'))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * The track's procedures still published, in order, read past the scopes
     * and filtered by the track's company.
     *
     * @return Collection<int, Procedure>
     */
    public function procedures(Track $track): Collection
    {
        $ids = TrackItem::withoutGlobalScopes()
            ->where('track_id', $track->getKey())
            ->where('company_id', $track->company_id)
            ->orderBy('sort')
            ->orderBy('id')
            ->pluck('procedure_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($ids === []) {
            return new Collection;
        }

        $procedures = Procedure::withoutGlobalScopes()
            ->where('company_id', $track->company_id)
            ->where('state', ProcedureState::PUBLISHED->value)
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        return new Collection(array_values(array_filter(array_map(fn (int $id) => $procedures->get($id), $ids))));
    }

    /**
     * Every procedure id ever listed on a track, for the form (drafts and
     * archived included, so a save does not drop them silently).
     *
     * @return list<int>
     */
    public function itemIds(Track $track): array
    {
        return TrackItem::withoutGlobalScopes()
            ->where('track_id', $track->getKey())
            ->orderBy('sort')
            ->orderBy('id')
            ->pluck('procedure_id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Per procedure: read (by the rule above) and the first time this person
     * read any version.
     *
     * @param  array<int, int>  $procedureIds
     * @return array<int, array{read: bool, first_read_at: ?string}>
     */
    protected function readStatus(User $user, array $procedureIds, int $companyId): array
    {
        if ($procedureIds === []) {
            return [];
        }

        $thresholds = Version::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereIn('procedure_id', $procedureIds)
            ->where('asks_reread', true)
            ->groupBy('procedure_id')
            ->selectRaw('procedure_id, max(number) as threshold')
            ->pluck('threshold', 'procedure_id');

        $reads = Read::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('user_id', $user->getKey())
            ->whereIn('procedure_id', $procedureIds)
            ->groupBy('procedure_id')
            ->selectRaw('procedure_id, max(version_number) as latest, min(read_at) as first_read_at')
            ->get()
            ->keyBy('procedure_id');

        $status = [];

        foreach ($procedureIds as $id) {
            $read = $reads->get($id);
            $threshold = (int) ($thresholds[$id] ?? 0);

            $status[$id] = [
                'read'          => $read !== null && (int) $read->latest >= $threshold,
                'first_read_at' => $read?->first_read_at,
            ];
        }

        return $status;
    }

    /**
     * @return Collection<int, User>
     */
    protected function assignedUsers(Track $track): Collection
    {
        $companyId = (int) $track->company_id;
        $assignees = TrackAssignee::withoutGlobalScopes()->where('track_id', $track->getKey())->where('company_id', $companyId)->get();
        $roleIds = $assignees->pluck('role_id')->filter()->map(fn ($id): int => (int) $id)->all();
        $memberIds = DB::table('user_allowed_companies')->where('company_id', $companyId)->select('user_id');

        return User::withoutGlobalScopes()
            ->where('is_active', true)
            ->whereIn('id', $memberIds)
            ->where(function ($query) use ($assignees, $roleIds, $companyId): void {
                $query->whereIn('id', $assignees->pluck('user_id')->filter()->all());

                if ($roleIds !== []) {
                    $query->orWhereIn('id', DB::table('company_membership_roles')
                        ->where('company_id', $companyId)
                        ->whereIn('role_id', $roleIds)
                        ->select('user_id'))
                        ->orWhereIn('id', DB::table('model_has_roles')
                            ->where('model_type', (new User)->getMorphClass())
                            ->whereIn('role_id', $roleIds)
                            ->select('model_id'));
                }
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * A person's roles that count in this company: tenant roles held there,
     * and global roles (the caller has already required membership).
     *
     * @return list<int>
     */
    protected function roleIdsOf(User $user, int $companyId): array
    {
        $tenant = app(TenantRoleResolver::class)->roleIdsFor($user, $companyId);
        $global = DB::table('model_has_roles')
            ->where('model_type', $user->getMorphClass())
            ->where('model_id', $user->getKey())
            ->pluck('role_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        return array_values(array_unique(array_merge($tenant, $global)));
    }

    /**
     * The company's own published procedures, in the order given. A draft,
     * an archived procedure, another company's or a missing id refuses.
     * A procedure already on the track may stay after it was archived or
     * taken back to draft: otherwise the track could never be saved again
     * until someone removed it (progress counts published ones only).
     *
     * @param  array<int, mixed>  $ids
     * @param  list<int>  $alreadyOnTrack
     * @return list<int>
     */
    protected function procedureIdsFor(array $ids, int $companyId, array $alreadyOnTrack = []): array
    {
        $ids = array_values(array_unique(array_map('intval', array_filter($ids, 'is_numeric'))));

        if (count($ids) > self::MAX_PROCEDURES) {
            throw ValidationException::withMessages(['procedure_ids' => __('procedures::training.errors.too-many')]);
        }

        if ($ids === []) {
            return [];
        }

        $found = Procedure::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereIn('id', $ids)
            ->where(fn ($query) => $query
                ->where('state', ProcedureState::PUBLISHED->value)
                ->when($alreadyOnTrack !== [], fn ($inner) => $inner->orWhereIn('id', $alreadyOnTrack)))
            ->count();

        if ($found !== count($ids)) {
            throw ValidationException::withMessages(['procedure_ids' => __('procedures::training.errors.procedure-not-found')]);
        }

        return $ids;
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return list<int>
     */
    protected function roleIdsFor(array $ids, int $companyId): array
    {
        $ids = array_values(array_unique(array_map('intval', array_filter($ids, 'is_numeric'))));

        if (count($ids) > self::MAX_ASSIGNEES) {
            throw ValidationException::withMessages(['role_ids' => __('procedures::training.errors.too-many')]);
        }

        if (array_diff($ids, array_keys($this->roleOptions($companyId))) !== []) {
            throw ValidationException::withMessages(['role_ids' => __('procedures::training.errors.role-not-found')]);
        }

        return $ids;
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return list<int>
     */
    protected function userIdsFor(array $ids, int $companyId): array
    {
        $ids = array_values(array_unique(array_map('intval', array_filter($ids, 'is_numeric'))));

        if (count($ids) > self::MAX_ASSIGNEES) {
            throw ValidationException::withMessages(['user_ids' => __('procedures::training.errors.too-many')]);
        }

        if ($ids === []) {
            return [];
        }

        $found = User::withoutGlobalScopes()
            ->where('is_active', true)
            ->whereIn('id', $ids)
            ->whereIn('id', DB::table('user_allowed_companies')->where('company_id', $companyId)->select('user_id'))
            ->count();

        if ($found !== count($ids)) {
            throw ValidationException::withMessages(['user_ids' => __('procedures::training.errors.user-not-member')]);
        }

        return $ids;
    }
}
