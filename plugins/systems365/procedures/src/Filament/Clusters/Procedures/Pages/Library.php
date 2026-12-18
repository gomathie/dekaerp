<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Systems365\Procedure\Enums\Difficulty;
use Systems365\Procedure\Enums\ProcedureState;
use Systems365\Procedure\Filament\Clusters\Procedures;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Space;
use Systems365\Procedure\Models\Version;
use Systems365\Procedure\Services\ProcedureFiles;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;

/**
 * The library (plan 14 Task 5, mockup screen 1): spaces and folders on the
 * left, the procedures of the chosen shelf on the right.
 *
 * Readers see published procedures only, and what they see of each row
 * (title, steps, tags, photo) comes from its published version, never the
 * draft columns (D-SOP-4). Editors also see drafts, marked Draft.
 *
 * Everything is read for the current company only, by an explicit
 * company_id filter past the scopes: in "All companies" mode CompanyScope
 * would mix two clients' shelves, and HiTrace and TRACE365 work in the same
 * trade. The search is a plain text filter until plan 14 Task 6 brings
 * ProcedureSearch.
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
        $this->q = mb_substr(trim($this->q), 0, 100);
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
        $children = $this->folders()->groupBy(fn (Folder $folder): int => (int) $folder->parent_id);
        $ids = [];
        $queue = [$folderId];

        while ($queue !== []) {
            $id = array_shift($queue);

            if (isset($ids[$id])) {
                continue;
            }

            $ids[$id] = true;

            foreach ($children->get($id, collect()) as $child) {
                $queue[] = (int) $child->id;
            }
        }

        return array_keys($ids);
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
     * The rows of the list, each built from what this person may see.
     *
     * @return array{rows: list<array<string, mixed>>, tags: list<string>, more: bool}
     */
    public function listing(): array
    {
        return once(function (): array {
            $query = $this->visibleQuery()->with('owner:id,name');

            if ($folder = $this->currentFolder()) {
                $query->whereIn('folder_id', $this->descendantIds((int) $folder->id));
            } elseif ($space = $this->currentSpace()) {
                $query->whereIn('folder_id', $this->folders()->where('space_id', $space->id)->modelKeys());
            }

            if (($term = trim($this->q)) !== '') {
                $like = '%'.addcslashes(mb_substr($term, 0, 100), '\\%_').'%';

                // Published procedures match on their published text
                // (search_text follows the version), so a reader never finds
                // one by words only in an unpublished draft. Drafts, shown to
                // editors only, match on their title.
                $query->where(fn (Builder $where) => $where
                    ->where(fn (Builder $published) => $published
                        ->where('state', ProcedureState::PUBLISHED->value)
                        ->where('search_text', 'ilike', $like))
                    ->orWhere(fn (Builder $draft) => $draft
                        ->where('state', ProcedureState::DRAFT->value)
                        ->where('title', 'ilike', $like)));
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

    public function newProcedureUrl(): ?string
    {
        if (! ProceduresAccess::mayCreate(auth()->user(), $this->companyId())) {
            return null;
        }

        return ProcedureResource::getUrl('create', array_filter(['folder' => $this->folder]));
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
