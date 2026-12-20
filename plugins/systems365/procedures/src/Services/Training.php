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
use Systems365\Security\Models\Role;
use Systems365\Security\Models\User;
use Systems365\Security\Services\SeatCapacityService;
use Systems365\Security\Services\TenantRoleResolver;

/**
 * Training tracks and reads (plan 12 Task 8, D-SOP-9). The one rule for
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
 * "Member" is SeatCapacityService::activeMembersQuery(), the definition the
 * company's seats are counted by: active, not deleted, and not DEKA's own
 * support staff, whose names and platform roles a client must not be shown.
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
     * $shownVersion is the version the person had on screen. It is only
     * compared: when a newer one was published while they were reading, the
     * confirm is refused, or their name would stand on a text they never
     * saw. The number stored is always the server's own.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function confirmRead(Procedure $procedure, User $actor, int $shownVersion): Read
    {
        return DB::transaction(function () use ($procedure, $actor, $shownVersion): Read {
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

            if ((int) $version->number !== $shownVersion) {
                throw ValidationException::withMessages(['procedure' => __('procedures::training.errors.changed')]);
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
        return $this->progressFor(new Collection([$track]), $user, (int) $track->company_id)[(int) $track->getKey()];
    }

    /**
     * progress() for several tracks of one company, in four queries however
     * many tracks there are (the Library opens with this panel).
     *
     * @param  Collection<int, Track>  $tracks
     * @return array<int, array{done: int, total: int, next: ?Procedure}>
     */
    public function progressFor(Collection $tracks, User $user, int $companyId): array
    {
        $byTrack = $this->proceduresOf($tracks, $companyId);
        $ids = collect($byTrack)->flatMap(fn (Collection $procedures): array => $procedures->modelKeys())->unique()->values()->all();
        $status = $this->readStatus($user, $ids, $companyId);
        $progress = [];

        foreach ($byTrack as $trackId => $procedures) {
            $done = 0;
            $next = null;

            foreach ($procedures as $procedure) {
                if ($status[$procedure->getKey()]['read'] ?? false) {
                    $done++;
                } else {
                    $next ??= $procedure;
                }
            }

            $progress[$trackId] = ['done' => $done, 'total' => $procedures->count(), 'next' => $next];
        }

        return $progress;
    }

    /**
     * Everyone the track is for, with their progress. Only for someone who
     * may manage tracks in the track's company: it names other people.
     * `can_read` is false for someone the track names who may not open
     * procedures at all, so the manager asks for access instead of chasing
     * a person who "has not started".
     *
     * @return list<array{user: User, done: int, total: int, started_at: ?CarbonInterface, can_read: bool}>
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
        $users = $this->assignedUsers($track);
        $statuses = $this->readStatuses($users->modelKeys(), $procedures->modelKeys(), $companyId);
        $rows = [];

        // mayRead() below asks about each person; with their roles loaded
        // here and their memberships preloaded, it asks the database nothing.
        $users->load(['roles', 'permissions']);
        app(TenantRoleResolver::class)->preload($users->modelKeys());

        foreach ($users as $user) {
            $status = $statuses[(int) $user->getKey()] ?? [];
            $done = collect($status)->where('read', true)->count();
            $started = collect($status)->pluck('first_read_at')->filter()->min();

            $rows[] = [
                'user'       => $user,
                'done'       => $done,
                'total'      => $procedures->count(),
                'started_at' => $started ? Carbon::parse($started) : null,
                'can_read'   => ProceduresAccess::mayRead($user, $companyId),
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
        return $this->assignedCounts(new Collection([$track]), $actor, (int) $track->company_id)[(int) $track->getKey()] ?? 0;
    }

    /**
     * assignedCount() for several tracks of one company, in a fixed number
     * of queries (the Library's Team training panel).
     *
     * @param  Collection<int, Track>  $tracks
     * @return array<int, int>
     */
    public function assignedCounts(Collection $tracks, User $actor, int $companyId): array
    {
        if (! ProceduresAccess::mayManageTracks($actor, $companyId)) {
            return [];
        }

        return array_map('count', $this->assignedUserIds($tracks, $companyId));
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

        // The same people teamProgress() lists: support staff who hold a
        // named role are not in training.
        if (! app(SeatCapacityService::class)->activeMembersQuery($companyId)->where('users.id', $user->getKey())->exists()) {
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
     * Roles a track of this company may name: roles one of its active
     * members holds there (a tenant role) or globally. As id => name, for
     * the form. Never a platform role, and never one held here only by
     * support staff: roles are global, so any other name would tell this
     * client about DEKA or about another client.
     *
     * @return array<int, string>
     */
    public function roleOptions(int $companyId): array
    {
        $members = fn () => app(SeatCapacityService::class)->activeMembersQuery($companyId)->select('users.id');

        return DB::table('roles')
            ->where(fn ($query) => $query
                ->whereIn('id', DB::table('company_membership_roles')
                    ->where('company_id', $companyId)
                    ->whereIn('user_id', $members())
                    ->select('role_id'))
                ->orWhereIn('id', DB::table('model_has_roles')
                    ->where('model_type', (new User)->getMorphClass())
                    ->whereIn('model_id', $members())
                    ->select('role_id')))
            ->whereNotIn(DB::raw('LOWER(name)'), Role::getSystemRoleNames())
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * The company's people a track may name, as id => name, for the form.
     *
     * @return array<int, string>
     */
    public function memberOptions(int $companyId): array
    {
        return app(SeatCapacityService::class)->activeMembersQuery($companyId)
            ->orderBy('users.name')
            ->pluck('users.name', 'users.id')
            ->all();
    }

    /**
     * Who a track names, for its edit form: only those who may still be
     * named, and the names of the others. A person who left or a role nobody
     * holds any more would otherwise refuse every later save of the track,
     * with nothing on the form to remove.
     *
     * @return array{role_ids: list<int>, user_ids: list<int>, dropped: list<string>}
     */
    public function assigneesForForm(Track $track): array
    {
        $companyId = (int) $track->company_id;
        $assignees = TrackAssignee::withoutGlobalScopes()
            ->where('track_id', $track->getKey())
            ->where('company_id', $companyId)
            ->orderBy('id')
            ->get();

        $roleIds = $assignees->pluck('role_id')->filter()->map(fn ($id): int => (int) $id)->values()->all();
        $userIds = $assignees->pluck('user_id')->filter()->map(fn ($id): int => (int) $id)->values()->all();

        $staleRoles = array_diff($roleIds, array_keys($this->roleOptions($companyId)));
        $staleUsers = array_diff($userIds, array_keys($this->memberOptions($companyId)));

        $dropped = [
            ...($staleUsers === [] ? [] : User::withoutGlobalScopes()->whereIn('id', $staleUsers)->orderBy('name')->pluck('name')->all()),
            ...($staleRoles === [] ? [] : DB::table('roles')->whereIn('id', $staleRoles)->orderBy('name')->pluck('name')->all()),
        ];

        return [
            'role_ids' => array_values(array_diff($roleIds, $staleRoles)),
            'user_ids' => array_values(array_diff($userIds, $staleUsers)),
            'dropped'  => array_values(array_map('strval', $dropped)),
        ];
    }

    /**
     * The track's procedures still published, in order, read past the scopes
     * and filtered by the track's company.
     *
     * @return Collection<int, Procedure>
     */
    public function procedures(Track $track): Collection
    {
        return $this->proceduresOf(new Collection([$track]), (int) $track->company_id)[(int) $track->getKey()];
    }

    /**
     * procedures() for several tracks of one company, in two queries.
     *
     * @param  Collection<int, Track>  $tracks
     * @return array<int, Collection<int, Procedure>>
     */
    protected function proceduresOf(Collection $tracks, int $companyId): array
    {
        $items = TrackItem::withoutGlobalScopes()
            ->whereIn('track_id', $tracks->modelKeys())
            ->where('company_id', $companyId)
            ->orderBy('sort')
            ->orderBy('id')
            ->get(['id', 'track_id', 'procedure_id']);

        $procedures = $items->isEmpty() ? new Collection : Procedure::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('state', ProcedureState::PUBLISHED->value)
            ->whereIn('id', $items->pluck('procedure_id')->unique()->all())
            ->get()
            ->keyBy('id');

        $result = [];

        foreach ($tracks as $track) {
            $result[(int) $track->getKey()] = new Collection($items
                ->where('track_id', $track->getKey())
                ->toBase()
                ->map(fn (TrackItem $item): ?Procedure => $procedures->get($item->procedure_id))
                ->filter()
                ->values()
                ->all());
        }

        return $result;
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
        return $this->readStatuses([(int) $user->getKey()], $procedureIds, $companyId)[(int) $user->getKey()] ?? [];
    }

    /**
     * readStatus() for several people: the versions that asked for a new
     * read once, and everyone's reads in one grouped query.
     *
     * @param  array<int, int>  $userIds
     * @param  array<int, int>  $procedureIds
     * @return array<int, array<int, array{read: bool, first_read_at: ?string}>>
     */
    protected function readStatuses(array $userIds, array $procedureIds, int $companyId): array
    {
        if ($procedureIds === [] || $userIds === []) {
            return [];
        }

        $thresholds = Version::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereIn('procedure_id', $procedureIds)
            ->where('asks_reread', true)
            ->groupBy('procedure_id')
            ->selectRaw('procedure_id, max(number) as threshold')
            ->pluck('threshold', 'procedure_id');

        $rows = Read::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereIn('user_id', $userIds)
            ->whereIn('procedure_id', $procedureIds)
            ->groupBy('user_id', 'procedure_id')
            ->selectRaw('user_id, procedure_id, max(version_number) as latest, min(read_at) as first_read_at')
            ->toBase()
            ->get();

        $reads = [];

        foreach ($rows as $row) {
            $reads[(int) $row->user_id][(int) $row->procedure_id] = $row;
        }

        $statuses = [];

        foreach ($userIds as $userId) {
            foreach ($procedureIds as $id) {
                $read = $reads[$userId][$id] ?? null;

                $statuses[$userId][$id] = [
                    'read'          => $read !== null && (int) $read->latest >= (int) ($thresholds[$id] ?? 0),
                    'first_read_at' => $read?->first_read_at,
                ];
            }
        }

        return $statuses;
    }

    /**
     * @return Collection<int, User>
     */
    protected function assignedUsers(Track $track): Collection
    {
        $ids = $this->assignedUserIds(new Collection([$track]), (int) $track->company_id)[(int) $track->getKey()];

        return $ids === [] ? new Collection : User::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->get();
    }

    /**
     * The people each track is for: named on it, or holding a named role in
     * this company or globally, and always one of its active members.
     *
     * @param  Collection<int, Track>  $tracks
     * @return array<int, list<int>>
     */
    protected function assignedUserIds(Collection $tracks, int $companyId): array
    {
        $assignees = TrackAssignee::withoutGlobalScopes()
            ->whereIn('track_id', $tracks->modelKeys())
            ->where('company_id', $companyId)
            ->get(['id', 'track_id', 'role_id', 'user_id']);

        $members = app(SeatCapacityService::class)->activeMembersQuery($companyId)
            ->distinct()
            ->pluck('users.id')
            ->map(fn ($id): int => (int) $id)
            ->flip();

        $roleIds = $assignees->pluck('role_id')->filter()->map(fn ($id): int => (int) $id)->unique()->values()->all();
        $holders = [];

        if ($roleIds !== []) {
            $tenant = DB::table('company_membership_roles')
                ->where('company_id', $companyId)
                ->whereIn('role_id', $roleIds)
                ->get(['role_id', 'user_id as holder_id']);

            // Limited to this company's people in the query itself: a global
            // role can be held by every client's staff.
            $global = DB::table('model_has_roles')
                ->where('model_type', (new User)->getMorphClass())
                ->whereIn('role_id', $roleIds)
                ->whereIn('model_id', DB::table('user_allowed_companies')->where('company_id', $companyId)->select('user_id'))
                ->get(['role_id', 'model_id as holder_id']);

            foreach ($tenant->concat($global) as $row) {
                $holders[(int) $row->role_id][] = (int) $row->holder_id;
            }
        }

        $result = [];

        foreach ($tracks as $track) {
            $ids = [];

            foreach ($assignees->where('track_id', $track->getKey()) as $assignee) {
                $named = $assignee->role_id ? ($holders[(int) $assignee->role_id] ?? []) : [(int) $assignee->user_id];

                foreach ($named as $id) {
                    if ($members->has($id)) {
                        $ids[$id] = $id;
                    }
                }
            }

            $result[(int) $track->getKey()] = array_values($ids);
        }

        return $result;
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

        $found = app(SeatCapacityService::class)->activeMembersQuery($companyId)
            ->whereIn('users.id', $ids)
            ->distinct()
            ->count('users.id');

        if ($found !== count($ids)) {
            throw ValidationException::withMessages(['user_ids' => __('procedures::training.errors.user-not-member')]);
        }

        return $ids;
    }
}
