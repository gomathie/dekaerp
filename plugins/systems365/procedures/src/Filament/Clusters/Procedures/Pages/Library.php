<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Systems365\Procedure\Enums\Difficulty;
use Systems365\Procedure\Enums\NoteState;
use Systems365\Procedure\Enums\ProcedureState;
use Systems365\Procedure\Filament\Clusters\Procedures;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource;
use Systems365\Procedure\Models\FieldNote;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Space;
use Systems365\Procedure\Models\Track;
use Systems365\Procedure\Models\Version;
use Systems365\Procedure\Services\DefaultSpaces;
use Systems365\Procedure\Services\ProcedureChecks;
use Systems365\Procedure\Services\ProcedureFiles;
use Systems365\Procedure\Services\ProcedureSearch;
use Systems365\Procedure\Services\Training;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Enums\LetterType;
use Systems365\Support\Filament\Resources\LetterResource;
use Systems365\Support\Models\Letter;

/**
 * The library (plan 12 Task 5, mockup screen 1): spaces and folders on the
 * left, the procedures of the chosen shelf on the right.
 *
 * Readers see published procedures only, and what they see of each row
 * (title, steps, tags, photo) comes from its published version, never the
 * draft columns (D-SOP-4). Editors also see drafts, marked Draft.
 *
 * Everything is read for the current company only, by an explicit
 * company_id filter past the scopes: in "All companies" mode CompanyScope
 * would mix two clients' shelves, and HiTrace and TRACE365 work in the same
 * trade. A search goes through ProcedureSearch (plan 12 Task 6), the one
 * search of procedures.
 */
class Library extends Page
{
    protected static ?string $cluster = Procedures::class;

    protected static ?string $slug = 'library';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-book-open';

    protected static ?int $navigationSort = 1;

    protected string $view = 'procedures::filament.pages.library';

    /**
     * Rows considered before the tag filter, and rows shown. Tags are read
     * from each published version, so the tag filter runs on this set; a
     * shelf with more asks for a search to narrow it.
     */
    public const CANDIDATES = 200;

    public const SHOWN = 50;

    #[Url]
    public ?int $space = null;

    #[Url]
    public ?int $folder = null;

    #[Url]
    public string $q = '';

    #[Url]
    public ?string $tag = null;

    /**
     * Why not HasPageShield: readers are everyone with the procedure read
     * permission (D-SOP-14), so the page asks that permission rather than a
     * page permission of its own (excluded in config/filament-shield.php).
     * And a canAccess() written here replaces the trait's anyway, which is how
     * pages opened to everyone before (AGENTS.md).
     */
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && ProceduresAccess::enabledForCurrent()
            && ProceduresAccess::mayRead($user, ProceduresAccess::currentCompanyId());
    }

    public static function getNavigationLabel(): string
    {
        return __('procedures::procedures.library.navigation');
    }

    public function getTitle(): string
    {
        return __('procedures::procedures.library.title');
    }

    public function getHeading(): string
    {
        return '';
    }

    public function updatedQ(): void
    {
        $this->q = mb_substr(trim($this->q), 0, ProcedureSearch::MAX_LENGTH);
    }

    public function chooseSpace(?int $space): void
    {
        $this->space = $space;
        $this->folder = null;
        $this->tag = null;
    }

    public function chooseFolder(int $folder): void
    {
        $owner = $this->folders()->firstWhere('id', $folder);

        if (! $owner) {
            return;
        }

        $this->space = (int) $owner->space_id;
        $this->folder = $folder;
        $this->tag = null;
    }

    public function toggleTag(string $tag): void
    {
        $this->tag = $this->tag === $tag ? null : mb_substr($tag, 0, 100);
    }

    protected function companyId(): ?int
    {
        return ProceduresAccess::currentCompanyId();
    }

    protected function isEditor(): bool
    {
        return ProceduresAccess::mayEdit(auth()->user(), $this->companyId());
    }

    /**
     * @return Collection<int, Space>
     */
    public function spaces(): Collection
    {
        return once(fn (): Collection => Space::withoutGlobalScopes()
            ->where('company_id', $this->companyId())
            ->orderBy('sort')
            ->orderBy('name')
            ->get());
    }

    /**
     * @return Collection<int, Folder>
     */
    public function folders(): Collection
    {
        return once(fn (): Collection => Folder::withoutGlobalScopes()
            ->where('company_id', $this->companyId())
            ->orderBy('sort')
            ->orderBy('name')
            ->get());
    }

    /**
     * Procedures this person may see on the shelf: published for readers,
     * published and drafts for editors. Archived ones never show here.
     */
    protected function visibleQuery(): Builder
    {
        $states = $this->isEditor()
            ? [ProcedureState::PUBLISHED->value, ProcedureState::DRAFT->value]
            : [ProcedureState::PUBLISHED->value];

        return Procedure::withoutGlobalScopes()
            ->where('company_id', $this->companyId())
            ->whereIn('state', $states);
    }

    /**
     * Count of visible procedures per folder, the folder's sub-folders
     * included, and per space.
     *
     * @return array{folders: array<int, int>, spaces: array<int, int>, all: int}
     */
    public function counts(): array
    {
        return once(function (): array {
            $own = $this->visibleQuery()
                ->selectRaw('folder_id, count(*) as total')
                ->groupBy('folder_id')
                ->pluck('total', 'folder_id')
                ->map(fn ($total): int => (int) $total)
                ->all();

            $folders = [];
            $spaces = [];

            foreach ($this->folders() as $folder) {
                $total = 0;

                foreach ($this->descendantIds((int) $folder->id) as $id) {
                    $total += $own[$id] ?? 0;
                }

                $folders[(int) $folder->id] = $total;
                $spaces[(int) $folder->space_id] = ($spaces[(int) $folder->space_id] ?? 0) + ($own[(int) $folder->id] ?? 0);
            }

            // The Letters and Legal spaces also count the company's letters
            // (owner, 2026-12-26), read by the same rule as their list.
            foreach ($this->spaces() as $item) {
                if ($this->letterKind($item) !== null) {
                    $spaces[(int) $item->id] = ($spaces[(int) $item->id] ?? 0) + $this->letterCount($item);
                }
            }

            return ['folders' => $folders, 'spaces' => $spaces, 'all' => array_sum($own)];
        });
    }

    /**
     * The folder and every folder below it. Walks the parent links of the
     * company's own folders only, with a seen list so a damaged tree cannot
     * loop.
     *
     * @return list<int>
     */
    protected function descendantIds(int $folderId): array
    {
        return Folder::subtreeIds($this->folders(), $folderId);
    }

    /**
     * The folders of one space as a tree, for the left column.
     *
     * @return list<array{id: int, name: string, count: int, depth: int}>
     */
    public function folderTree(int $spaceId): array
    {
        $folders = $this->folders()->where('space_id', $spaceId);
        $children = $folders->groupBy(fn (Folder $folder): int => (int) $folder->parent_id);
        $counts = $this->counts()['folders'];
        $rows = [];
        $seen = [];

        $walk = function (int $parentId, int $depth) use (&$walk, &$rows, &$seen, $children, $counts): void {
            foreach ($children->get($parentId, collect()) as $folder) {
                if (isset($seen[$folder->id]) || $depth > Folder::MAX_DEPTH) {
                    continue;
                }

                $seen[$folder->id] = true;
                $rows[] = ['id' => (int) $folder->id, 'name' => (string) $folder->name, 'count' => $counts[(int) $folder->id] ?? 0, 'depth' => $depth];
                $walk((int) $folder->id, $depth + 1);
            }
        };

        $walk(0, 0);

        return $rows;
    }

    public function currentSpace(): ?Space
    {
        return $this->space ? $this->spaces()->firstWhere('id', $this->space) : null;
    }

    public function currentFolder(): ?Folder
    {
        return $this->folder ? $this->folders()->firstWhere('id', $this->folder) : null;
    }

    /**
     * The folders from the space down to the chosen one, for the path chips.
     * The Library has no side tree any more (user, 2026-12-24: one sidebar
     * only, a space in one click), so the path is how someone climbs back up.
     *
     * @return list<array{id: int, name: string}>
     */
    public function folderPath(): array
    {
        $path = [];
        $seen = [];
        $folder = $this->currentFolder();

        while ($folder && ! isset($seen[$folder->id]) && count($seen) < Folder::MAX_DEPTH) {
            $seen[$folder->id] = true;
            array_unshift($path, ['id' => (int) $folder->id, 'name' => (string) $folder->name]);
            $folder = $folder->parent_id ? $this->folders()->firstWhere('id', $folder->parent_id) : null;
        }

        return $path;
    }

    /**
     * The folders one level below where the person stands: the space's top
     * folders, or the chosen folder's children. Counts come from the same
     * tree the old side panel used, so nothing is counted a second way.
     *
     * @return list<array{id: int, name: string, count: int}>
     */
    public function subfolders(): array
    {
        $space = $this->currentSpace();

        if (! $space) {
            return [];
        }

        $parentId = (int) ($this->currentFolder()?->id ?? 0);
        $counts = collect($this->folderTree((int) $space->id))->keyBy('id');

        return $this->folders()
            ->where('space_id', $space->id)
            ->filter(fn (Folder $folder): bool => (int) $folder->parent_id === $parentId)
            ->map(fn (Folder $folder): array => [
                'id'    => (int) $folder->id,
                'name'  => (string) $folder->name,
                'count' => (int) ($counts->get((int) $folder->id)['count'] ?? 0),
            ])
            ->values()
            ->all();
    }

    /**
     * The rows of the list, each built from what this person may see.
     *
     * @return array{rows: list<array<string, mixed>>, tags: list<string>, more: bool}
     */
    public function listing(): array
    {
        return once(function (): array {
            if (($term = trim($this->q)) !== '') {
                // The one search (ProcedureSearch, plan 12 Task 6): best
                // first, published procedures matched only on their published
                // version, drafts only for editors. It caps at its own
                // MAX_RESULTS, so "more" means the cap was reached. The chosen
                // tag is applied below, as when browsing: passed to the search
                // it hid every other tag chip, because the chips are counted
                // over the rows before the tag filter.
                $procedures = ProcedureSearch::search(
                    (int) $this->companyId(),
                    $term,
                    $this->currentFolder()?->id,
                    [],
                    $this->isEditor(),
                    $this->currentFolder() ? null : $this->currentSpace()?->id,
                )->load('owner:id,name');
                $more = $procedures->count() >= ProcedureSearch::MAX_RESULTS;
            } else {
                $query = $this->visibleQuery()->with('owner:id,name');

                if ($folder = $this->currentFolder()) {
                    $query->whereIn('folder_id', $this->descendantIds((int) $folder->id));
                } elseif ($space = $this->currentSpace()) {
                    $query->whereIn('folder_id', $this->folders()->where('space_id', $space->id)->modelKeys());
                }

                // Sorted by the title the shelf shows: a published procedure's
                // newest version, a draft's own title. Sorting by the draft column
                // put a reader's list in the order of unpublished titles and let
                // the order hint at them (review of f057d4b8d).
                $procedures = $query
                    ->orderByRaw(
                        "coalesce(case when procedures_procedures.state = ? then (
                            select v.snapshot->>'title' from procedures_versions v
                            where v.procedure_id = procedures_procedures.id
                              and v.company_id = procedures_procedures.company_id
                            order by v.number desc limit 1
                        ) end, procedures_procedures.title)",
                        [ProcedureState::PUBLISHED->value],
                    )
                    ->orderBy('id')
                    ->limit(self::CANDIDATES + 1)
                    ->get();
                $more = $procedures->count() > self::CANDIDATES;
                $procedures = $procedures->take(self::CANDIDATES);
            }

            $published = $this->publishedSummaries($procedures->where('state', ProcedureState::PUBLISHED)->modelKeys());
            $drafts = $this->draftSummaries($procedures->where('state', ProcedureState::DRAFT)->modelKeys());

            $rows = [];
            $tagCounts = [];

            foreach ($procedures as $procedure) {
                $summary = $published[$procedure->id] ?? $drafts[$procedure->id] ?? null;

                if ($summary === null) {
                    continue;
                }

                foreach ($summary['tags'] as $tag) {
                    $tagCounts[$tag] = ($tagCounts[$tag] ?? 0) + 1;
                }

                if ($this->tag !== null && ! in_array($this->tag, $summary['tags'], true)) {
                    continue;
                }

                $rows[] = $this->row($procedure, $summary);
            }

            arsort($tagCounts);

            return [
                'rows' => array_slice($rows, 0, self::SHOWN),
                'tags' => array_slice(array_map('strval', array_keys($tagCounts)), 0, 6),
                'more' => $more || count($rows) > self::SHOWN,
            ];
        });
    }

    /**
     * The newest version of each procedure, read in one query and only the
     * parts the list shows (the full snapshot can be large).
     *
     * @param  list<int>  $ids
     * @return array<int, array{title: string, steps: int, minutes: ?int, difficulty: ?Difficulty, tags: list<string>, photo: ?string}>
     */
    protected function publishedSummaries(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $rows = Version::withoutGlobalScopes()
            ->where('company_id', $this->companyId())
            ->whereIn('procedure_id', $ids)
            ->selectRaw("DISTINCT ON (procedure_id) procedure_id,
                snapshot->>'title' as title,
                snapshot->>'minutes' as minutes,
                snapshot->>'difficulty' as difficulty,
                coalesce(jsonb_array_length(snapshot->'steps'), 0) as step_count,
                snapshot->'tags' as tags,
                jsonb_path_query_first(snapshot, '$.steps[*].photos[0].path') #>> '{}' as photo")
            ->orderBy('procedure_id')
            ->orderByDesc('number')
            ->toBase()
            ->get();

        $summaries = [];

        foreach ($rows as $row) {
            $tags = json_decode((string) $row->tags, true);

            $summaries[(int) $row->procedure_id] = [
                'title'      => (string) $row->title,
                'steps'      => (int) $row->step_count,
                'minutes'    => is_numeric($row->minutes) ? (int) $row->minutes : null,
                'difficulty' => Difficulty::tryFrom((string) $row->difficulty),
                'tags'       => is_array($tags) ? array_values(array_map('strval', array_filter($tags, 'is_scalar'))) : [],
                'photo'      => is_string($row->photo) ? $row->photo : null,
            ];
        }

        return $summaries;
    }

    /**
     * Drafts never published: shown to editors from the draft columns.
     *
     * @param  list<int>  $ids
     * @return array<int, array{title: string, steps: int, minutes: ?int, difficulty: ?Difficulty, tags: list<string>, photo: ?string}>
     */
    protected function draftSummaries(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $procedures = Procedure::withoutGlobalScopes()
            ->where('company_id', $this->companyId())
            ->whereIn('id', $ids)
            ->withCount(['steps' => fn (Builder $query) => $query->withoutGlobalScopes()])
            ->with(['tags' => fn ($query) => $query->withoutGlobalScopes()->where('procedures_tags.company_id', $this->companyId())])
            ->get();

        $summaries = [];

        foreach ($procedures as $procedure) {
            $summaries[(int) $procedure->id] = [
                'title'      => (string) $procedure->title,
                'steps'      => (int) $procedure->steps_count,
                'minutes'    => $procedure->minutes,
                'difficulty' => $procedure->difficulty,
                'tags'       => $procedure->tags->pluck('name')->map(fn ($name): string => (string) $name)->sort()->values()->all(),
                'photo'      => null,
            ];
        }

        return $summaries;
    }

    /**
     * @param  array{title: string, steps: int, minutes: ?int, difficulty: ?Difficulty, tags: list<string>, photo: ?string}  $summary
     * @return array<string, mixed>
     */
    protected function row(Procedure $procedure, array $summary): array
    {
        $status = $procedure->checkStatus();
        $checked = $procedure->lastCheckedAt();

        $meta = array_filter([
            trans_choice('procedures::procedures.library.steps', $summary['steps'], ['count' => $summary['steps']]),
            $summary['minutes'] ? __('procedures::procedures.library.minutes', ['count' => $summary['minutes']]) : null,
            $summary['difficulty']?->getLabel(),
            $procedure->owner?->name,
            $status !== 'draft' && $checked ? __('procedures::procedures.library.checked-on', ['date' => $checked->translatedFormat('j M')]) : null,
        ]);

        return [
            'id'     => (int) $procedure->id,
            'url'    => ReadProcedure::getUrl(['procedure' => $procedure->id]),
            'title'  => $summary['title'],
            'meta'   => implode(' · ', $meta),
            'tags'   => array_slice($summary['tags'], 0, 4),
            'photo'  => $summary['photo'] && ProcedureFiles::isPath($summary['photo'], ProcedureFiles::PHOTO)
                ? ProcedureFiles::urlFor((int) $procedure->company_id, $summary['photo'])
                : null,
            'status' => $status,
        ];
    }

    /**
     * Which letters a default space shows beside its procedures (owner,
     * 2026-12-26: the Letters space looked empty while the company had
     * letters). 'letters' for the Letters space, 'agreements' for Legal and
     * agreements, null for any other. Spaces carry no key, so they are
     * matched on DefaultSpaces' own names (any case), the names that service
     * gives them.
     *
     * @return 'letters'|'agreements'|null
     */
    public function letterKind(?Space $space): ?string
    {
        $name = mb_strtolower(trim((string) $space?->name));

        return match ($name) {
            mb_strtolower(DefaultSpaces::LETTERS)     => 'letters',
            mb_strtolower(DefaultSpaces::AGREEMENTS)  => 'agreements',
            default                                   => null,
        };
    }

    /**
     * The company's letters of that space's kind. Read only through
     * LetterResource::getEloquentQuery(), the letters list's own rule (the
     * current company, and only the kinds this person may list: an
     * agreement never reaches someone with letter rights only). Templates
     * stay on the letters page.
     */
    protected function letterQuery(Space $space): ?Builder
    {
        $kind = $this->letterKind($space);

        if ($kind === null || ! LetterResource::canViewAny()) {
            return null;
        }

        return LetterResource::getEloquentQuery()
            ->where('is_template', false)
            ->when(
                $kind === 'agreements',
                fn (Builder $query) => $query->whereIn('type', LetterType::agreementValues()),
                fn (Builder $query) => $query->whereNotIn('type', LetterType::agreementValues()),
            );
    }

    protected function letterCount(Space $space): int
    {
        return $this->letterQuery($space)?->count() ?? 0;
    }

    /**
     * The letters listed under the chosen Letters or Legal space, newest
     * first, each opening the letter. Shown on the space itself, not inside
     * a folder or a search (letters have no folders).
     *
     * @return list<array{id: int, url: string, title: string, meta: string}>
     */
    public function letters(): array
    {
        return once(function (): array {
            $space = $this->currentSpace();

            if (! $space || $this->currentFolder() || trim($this->q) !== '' || $this->tag !== null) {
                return [];
            }

            $query = $this->letterQuery($space);

            if ($query === null) {
                return [];
            }

            return $query
                ->orderByDesc('letter_date')
                ->orderByDesc('id')
                ->limit(self::SHOWN)
                ->get()
                ->map(fn (Letter $letter): array => [
                    'id'    => (int) $letter->getKey(),
                    'url'   => LetterResource::getUrl('view', ['record' => $letter->getKey()]),
                    'title' => (string) $letter->subject,
                    'meta'  => implode(' · ', array_filter([
                        (string) $letter->number,
                        $letter->type?->label(),
                        (string) $letter->recipient_name,
                        $letter->letter_date?->translatedFormat('j M Y'),
                    ])),
                ])
                ->all();
        });
    }

    public function lettersUrl(): ?string
    {
        return LetterResource::canViewAny() ? LetterResource::getUrl('index') : null;
    }

    public function newProcedureUrl(): ?string
    {
        if (! ProceduresAccess::mayCreate(auth()->user(), $this->companyId())) {
            return null;
        }

        return ProcedureResource::getUrl('create', array_filter(['folder' => $this->folder]));
    }

    /**
     * "To review" (plan 12 Task 7, D-SOP-7, D-SOP-8): procedures overdue for
     * a check and, for editors, procedures with open field notes. An editor
     * sees the company's; an owner who is not an editor only their own
     * overdue procedures; anyone else nothing. Read through ProcedureChecks
     * and FieldNotes, the one rules, for the current company only. A
     * published procedure is named by its published title.
     *
     * @return list<array{url: string, title: string, reason: string}>
     */
    public function reviewItems(): array
    {
        return once(function (): array {
            $user = auth()->user();
            $companyId = (int) $this->companyId();

            if (! $user instanceof User || ! ProceduresAccess::mayRead($user, $companyId)) {
                return [];
            }

            $isEditor = $this->isEditor();
            $items = [];

            $overdue = app(ProcedureChecks::class)->overdue($companyId, $isEditor ? null : (int) $user->getKey())->take(10);

            foreach ($overdue as $procedure) {
                $items[$procedure->id] = [
                    'url'    => ReadProcedure::getUrl(['procedure' => $procedure->id]),
                    'title'  => (string) ($procedure->currentVersion()?->snapshot['title'] ?? $procedure->title),
                    'reason' => __('procedures::checks-and-notes.review.overdue'),
                ];
            }

            if ($isEditor) {
                $withNotes = FieldNote::withoutGlobalScopes()
                    ->where('company_id', $companyId)
                    ->where('state', NoteState::OPEN->value)
                    ->selectRaw('procedure_id, count(*) as open_notes')
                    ->groupBy('procedure_id')
                    ->orderByRaw('min(id)')
                    ->limit(10)
                    ->pluck('open_notes', 'procedure_id');

                $procedures = Procedure::withoutGlobalScopes()
                    ->where('company_id', $companyId)
                    ->whereIn('id', $withNotes->keys())
                    ->get()
                    ->keyBy('id');

                foreach ($withNotes as $procedureId => $count) {
                    $procedure = $procedures->get($procedureId);

                    if (! $procedure || isset($items[$procedure->id])) {
                        continue;
                    }

                    $title = $procedure->isPublished()
                        ? ($procedure->currentVersion()?->snapshot['title'] ?? $procedure->title)
                        : $procedure->title;

                    $items[$procedure->id] = [
                        'url'    => ReadProcedure::getUrl(['procedure' => $procedure->id]),
                        'title'  => (string) $title,
                        'reason' => trans_choice('procedures::checks-and-notes.review.notes', (int) $count, ['count' => (int) $count]),
                    ];
                }
            }

            return array_values($items);
        });
    }

    /**
     * "Your training" (Task 8): the tracks of the current company that are
     * for this person, with how far they have got and the next procedure to
     * read (named by its published title). Training::tracksFor() requires
     * reading in that company.
     *
     * @return list<array{name: string, done: int, total: int, next_title: ?string, next_url: ?string}>
     */
    public function yourTraining(): array
    {
        return once(function (): array {
            $user = auth()->user();
            $companyId = $this->companyId();

            if (! $user instanceof User || $companyId === null) {
                return [];
            }

            $training = app(Training::class);
            $tracks = $training->tracksFor($user, $companyId)->take(20);
            $allProgress = $training->progressFor($tracks, $user, $companyId);
            $titles = $this->publishedSummaries(array_values(array_unique(array_filter(array_map(
                fn (array $progress): ?int => $progress['next']?->id,
                $allProgress,
            )))));
            $rows = [];

            foreach ($tracks as $track) {
                $progress = $allProgress[(int) $track->getKey()];
                $next = $progress['next'];

                $rows[] = [
                    'name'       => (string) $track->name,
                    'done'       => $progress['done'],
                    'total'      => $progress['total'],
                    'next_title' => $next ? (string) ($titles[$next->id]['title'] ?? $next->title) : null,
                    'next_url'   => $next ? ReadProcedure::getUrl(['procedure' => $next->id]) : null,
                ];
            }

            return $rows;
        });
    }

    /**
     * "Team training" (Task 8), for someone who may manage tracks in the
     * current company only (TrackResource::canAccess()): each track with the
     * number of people it is for and a link to its progress.
     *
     * @return list<array{name: string, people: int, url: string}>
     */
    public function teamTraining(): array
    {
        return once(function (): array {
            $user = auth()->user();

            if (! $user instanceof User || ! TrackResource::canAccess()) {
                return [];
            }

            $companyId = (int) $this->companyId();
            $tracks = Track::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->orderBy('name')
                ->limit(10)
                ->get();
            $people = app(Training::class)->assignedCounts($tracks, $user, $companyId);

            return $tracks
                ->map(fn (Track $track): array => [
                    'name'   => (string) $track->name,
                    'people' => $people[(int) $track->getKey()] ?? 0,
                    'url'    => TrackResource::getUrl('edit', ['record' => $track->getKey()]),
                ])
                ->all();
        });
    }

    /**
     * "Archived" (owner, 2026-12-28: restore archived procedures): archived
     * procedures never show on the shelf, so the people who may archive and
     * restore (delete_procedure_procedure in the current company) get them
     * listed here, newest first, titled from their newest version.
     *
     * @return list<array{title: string, url: string}>
     */
    public function archivedItems(): array
    {
        return once(function (): array {
            $companyId = (int) $this->companyId();

            if (! ProceduresAccess::mayDelete(auth()->user(), $companyId)) {
                return [];
            }

            return Procedure::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('state', ProcedureState::ARCHIVED->value)
                ->orderByDesc('updated_at')
                ->limit(20)
                ->get(['id', 'title'])
                ->map(fn (Procedure $procedure): array => [
                    'title' => (string) (Version::withoutGlobalScopes()
                        ->where('procedure_id', $procedure->id)
                        ->orderByDesc('number')
                        ->value(DB::raw("snapshot->>'title'")) ?? $procedure->title),
                    'url'   => ReadProcedure::getUrl(['procedure' => $procedure->id]),
                ])
                ->all();
        });
    }

    public function tracksUrl(): ?string
    {
        return TrackResource::canAccess() ? TrackResource::getUrl() : null;
    }

    public function spacesUrl(): ?string
    {
        return Procedures\Resources\SpaceResource::canAccess() ? Procedures\Resources\SpaceResource::getUrl() : null;
    }

    /**
     * "Ask Deka AI" opens the assistant panel with the search. Only offered
     * when this person may use Deka AI in the company; Deka AI is optional,
     * so its class is named by string.
     */
    public function mayAskDeka(): bool
    {
        $access = 'Systems365\\Assistant\\Support\\AssistantAccess';

        return class_exists($access) && $access::mayUse(auth()->user(), $this->companyId());
    }

    /**
     * The icon of a space, from a fixed list: an unknown icon name would
     * stop the page (blade-icons throws), and the name is typed by a person.
     */
    public static function spaceIcon(?string $icon): string
    {
        return array_key_exists((string) $icon, Procedures\Resources\SpaceResource::ICONS)
            ? (string) $icon
            : 'heroicon-o-folder';
    }
}
