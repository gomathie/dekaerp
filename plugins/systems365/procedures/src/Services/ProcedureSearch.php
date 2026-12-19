<?php

namespace Systems365\Procedure\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Systems365\Procedure\Enums\ProcedureState;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Tag;
use Systems365\Procedure\Models\Version;

/**
 * Search of one company's procedures (plan 12 Task 6, D-SOP-5): by title,
 * step text, tags, linked product names and model years, best first.
 *
 * The one search of procedures: the Library and Deka AI (Task 9) call it.
 * It reads only; the caller has already decided who is asking, and passes
 * includeDrafts only for an editor (ProceduresAccess::mayEdit).
 *
 * Rules, each the failure it prevents:
 * - The company is an explicit company_id filter past the scopes, never the
 *   session's scope: in "All companies" mode CompanyScope would mix two
 *   clients' shelves, and it lets shared (null) rows through. HiTrace and
 *   TRACE365 work in the same trade with the same tag names.
 * - A published procedure is matched only on what readers see: its newest
 *   version's title, tags and products (snapshot), and search_text, which
 *   only Publisher writes, from that same snapshot. Draft columns, the draft
 *   tag and product links, and draft steps are never read for it, so an
 *   unpublished word can neither make a reader find a procedure nor change
 *   its rank (D-SOP-4, protected decision "Procedure search").
 * - A draft-state procedure is searched only when includeDrafts is set, on
 *   its draft content, as the Library shows it to editors.
 * - Words from the person go into ILIKE only as bound values with \ % _
 *   escaped, so "50%" or "a_b" are literal; the query and the word count are
 *   capped, and at most MAX_RESULTS rows come back.
 */
class ProcedureSearch
{
    public const MAX_RESULTS = 50;

    public const MAX_LENGTH = 100;

    public const MAX_WORDS = 8;

    /**
     * A word that is a model year (four digits in this range) also matches a
     * tag that is that year or a range around it ("2016–2020").
     */
    public const FIRST_YEAR = 1950;

    public const LAST_YEAR = 2100;

    /**
     * Points per word: in the title, in a tag, elsewhere (summary, tools,
     * safety note, steps, commands, product names).
     */
    protected const TITLE_SCORE = 3;

    protected const TAG_SCORE = 2;

    protected const OTHER_SCORE = 1;

    /**
     * @param  list<string>  $tags  only procedures carrying every one of these tags (as shown: published tags for a published procedure)
     * @param  ?int  $spaceId  only procedures in this space's folders, when no folder is given
     * @return Collection<int, Procedure>
     */
    public static function search(
        int $companyId,
        string $query,
        ?int $folderId = null,
        array $tags = [],
        bool $includeDrafts = false,
        ?int $spaceId = null,
    ): Collection {
        $words = static::words($query);
        $tags = array_values(array_unique(array_filter(
            array_map(fn ($tag): string => mb_strtolower(trim(mb_substr((string) $tag, 0, 100))), $tags),
            fn (string $tag): bool => $tag !== '',
        )));

        // Nothing to look for: no list, rather than every procedure.
        if ($companyId <= 0 || ($words === [] && $tags === [])) {
            return new Collection;
        }

        $states = $includeDrafts
            ? [ProcedureState::PUBLISHED->value, ProcedureState::DRAFT->value]
            : [ProcedureState::PUBLISHED->value];

        $inner = Procedure::withoutGlobalScopes()
            ->where('procedures_procedures.company_id', $companyId)
            ->whereIn('procedures_procedures.state', $states)
            // The newest version of each procedure: the only snapshot readers see.
            ->leftJoinLateral(
                Version::withoutGlobalScopes()
                    ->select('snapshot')
                    ->whereColumn('procedures_versions.procedure_id', 'procedures_procedures.id')
                    ->where('procedures_versions.company_id', $companyId)
                    ->orderByDesc('number')
                    ->limit(1)
                    ->toBase(),
                'pv',
            );

        $folderIds = static::folderIds($companyId, $folderId, $spaceId);

        if ($folderIds !== null) {
            $inner->whereIn('procedures_procedures.folder_id', $folderIds);
        }

        foreach ($tags as $tag) {
            [$sql, $bindings] = static::byState(
                static::publishedTag('lower(pt.name) = ?', [$tag]),
                static::draftTag('lower(tg.name) = ?', [$tag]),
                $includeDrafts,
            );

            $inner->whereRaw($sql, $bindings);
        }

        $yearTags = static::yearTagNames($companyId, $words, $includeDrafts);

        $inner->select('procedures_procedures.id');
        $inner->selectRaw(
            "coalesce(case when procedures_procedures.state = ? then pv.snapshot->>'title' end, procedures_procedures.title) as sort_title",
            [ProcedureState::PUBLISHED->value],
        );

        $scores = [];

        foreach ($words as $index => $word) {
            [$sql, $bindings] = static::wordScore($word, $yearTags[$word] ?? null, $includeDrafts);
            $inner->selectRaw("({$sql}) as s{$index}", $bindings);
            $scores[] = "s{$index}";
        }

        $outer = DB::query()->fromSub($inner, 'matched')->select(['matched.id']);

        // Every word must be found somewhere; the points rank the rows.
        foreach ($scores as $score) {
            $outer->where("matched.{$score}", '>', 0);
        }

        $outer->selectRaw(($scores === [] ? '0' : implode(' + ', $scores)).' as score')
            ->orderByDesc('score')
            ->orderBy('matched.sort_title')
            ->orderBy('matched.id')
            ->limit(self::MAX_RESULTS);

        $ids = $outer->pluck('id')->map(fn ($id): int => (int) $id)->all();

        if ($ids === []) {
            return new Collection;
        }

        $procedures = Procedure::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        // In the order of the ranking, as an Eloquent collection so callers
        // can eager-load in one query (the Library loads owners).
        return new Collection(array_values(array_filter(
            array_map(fn (int $id): ?Procedure => $procedures->get($id), $ids),
        )));
    }

    /**
     * Whether a model year falls on a tag: the same year ("2018"), or a range
     * written with a hyphen, an en dash or an em dash ("2016-2020",
     * "2016–2020", "2016—2020"), ends included. A range written backwards
     * matches nothing.
     */
    public static function yearInRange(int $year, string $tag): bool
    {
        $tag = trim($tag);

        if (preg_match('/^\d{4}$/', $tag) === 1) {
            return (int) $tag === $year;
        }

        if (preg_match('/^(\d{4})\s*[-–—]\s*(\d{4})$/u', $tag, $match) !== 1) {
            return false;
        }

        return (int) $match[1] <= $year && $year <= (int) $match[2];
    }

    /**
     * The words of the query: at most MAX_LENGTH characters and MAX_WORDS
     * words, each once, lower case.
     *
     * @return list<string>
     */
    public static function words(string $query): array
    {
        $query = mb_strtolower(mb_substr(trim($query), 0, self::MAX_LENGTH));
        $words = preg_split('/\s+/u', $query, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_slice(array_values(array_unique($words)), 0, self::MAX_WORDS);
    }

    protected static function isYear(string $word): bool
    {
        return preg_match('/^\d{4}$/', $word) === 1
            && (int) $word >= self::FIRST_YEAR
            && (int) $word <= self::LAST_YEAR;
    }

    /**
     * For each year word, the company's tag names that cover that year,
     * lower case. Names come from each procedure's newest version only (the
     * published tags; older versions can never match, so reading them was
     * wasted work) and, for editors, its draft tags; a name only decides what to look
     * for, the match itself is still made on the procedure's own published
     * or draft tags.
     *
     * @param  list<string>  $words
     * @return array<string, list<string>>
     */
    protected static function yearTagNames(int $companyId, array $words, bool $includeDrafts): array
    {
        $years = array_values(array_filter($words, fn (string $word): bool => static::isYear($word)));

        if ($years === []) {
            return [];
        }

        $names = DB::query()
            ->fromSub(
                DB::query()
                    ->fromSub(
                        Version::withoutGlobalScopes()
                            ->where('company_id', $companyId)
                            ->selectRaw('distinct on (procedure_id) snapshot')
                            ->orderBy('procedure_id')
                            ->orderByDesc('number')
                            ->toBase(),
                        'newest',
                    )
                    ->selectRaw("jsonb_array_elements_text(case when jsonb_typeof(snapshot->'tags') = 'array' then snapshot->'tags' else '[]'::jsonb end) as name"),
                'version_tags',
            )
            ->where('name', '~', '[0-9]{4}')
            ->distinct()
            ->pluck('name');

        if ($includeDrafts) {
            $names = $names->merge(
                Tag::withoutGlobalScopes()->where('company_id', $companyId)->where('name', '~', '[0-9]{4}')->pluck('name'),
            );
        }

        $names = $names->map(fn ($name): string => (string) $name)->unique();
        $matches = [];

        foreach ($years as $year) {
            $matches[$year] = $names
                ->filter(fn (string $name): bool => static::yearInRange((int) $year, $name))
                ->map(fn (string $name): string => mb_strtolower($name))
                ->unique()
                ->values()
                ->all();
        }

        return $matches;
    }

    /**
     * The points one word earns a procedure, 0 when it is not found.
     *
     * @param  ?list<string>  $yearTags  for a year word, the tag names covering it
     * @return array{0: string, 1: list<mixed>}
     */
    protected static function wordScore(string $word, ?array $yearTags, bool $includeDrafts): array
    {
        $like = '%'.addcslashes($word, '\\%_').'%';

        $publishedTag = static::publishedTag('pt.name ilike ?', [$like]);
        $draftTag = static::draftTag('tg.name ilike ?', [$like]);

        // A year word still matches a tag that merely contains it ("Hilux
        // 2018", "MY2018"); the range list only adds tags that cover the
        // year without spelling it ("2016–2020"). Tags are not in
        // search_text, so dropping the plain match lost those procedures.
        if ($yearTags !== null && $yearTags !== []) {
            $placeholders = implode(', ', array_fill(0, count($yearTags), '?'));
            $publishedTag = static::either($publishedTag, static::publishedTag("lower(pt.name) in ({$placeholders})", $yearTags));
            $draftTag = static::either($draftTag, static::draftTag("lower(tg.name) in ({$placeholders})", $yearTags));
        }

        $published = static::points(
            ["coalesce(pv.snapshot->>'title', '') ilike ?", [$like]],
            $publishedTag,
            static::either(
                ["coalesce(procedures_procedures.search_text, '') ilike ?", [$like]],
                static::publishedProduct($like),
            ),
        );

        $draft = static::points(
            ['procedures_procedures.title ilike ?', [$like]],
            $draftTag,
            static::either(
                static::either(
                    ["concat_ws(' ', procedures_procedures.summary, procedures_procedures.tools, procedures_procedures.safety_note) ilike ?", [$like]],
                    ["exists (select 1 from procedures_steps st where st.procedure_id = procedures_procedures.id and st.company_id = procedures_procedures.company_id and concat_ws(' ', st.title, st.body, st.command) ilike ?)", [$like]],
                ),
                static::draftProduct($like),
            ),
        );

        return static::byState($published, $draft, $includeDrafts, numeric: true);
    }

    /**
     * The published expression for a published procedure, the draft one for
     * a draft (editors only). Without includeDrafts only published rows are
     * read at all, so the draft expression is left out.
     *
     * @param  array{0: string, 1: list<mixed>}  $published
     * @param  array{0: string, 1: list<mixed>}  $draft
     * @return array{0: string, 1: list<mixed>}
     */
    protected static function byState(array $published, array $draft, bool $includeDrafts, bool $numeric = false): array
    {
        $otherwise = $numeric ? '0' : 'false';

        if (! $includeDrafts) {
            return [
                "(case when procedures_procedures.state = ? then ({$published[0]}) else {$otherwise} end)",
                [ProcedureState::PUBLISHED->value, ...$published[1]],
            ];
        }

        return [
            "(case when procedures_procedures.state = ? then ({$published[0]}) when procedures_procedures.state = ? then ({$draft[0]}) else {$otherwise} end)",
            [ProcedureState::PUBLISHED->value, ...$published[1], ProcedureState::DRAFT->value, ...$draft[1]],
        ];
    }

    /**
     * @param  array{0: string, 1: list<mixed>}  $title
     * @param  array{0: string, 1: list<mixed>}  $tag
     * @param  array{0: string, 1: list<mixed>}  $other
     * @return array{0: string, 1: list<mixed>}
     */
    protected static function points(array $title, array $tag, array $other): array
    {
        return [
            '(case when '.$title[0].' then '.self::TITLE_SCORE.' else 0 end)'
                .' + (case when '.$tag[0].' then '.self::TAG_SCORE.' else 0 end)'
                .' + (case when '.$other[0].' then '.self::OTHER_SCORE.' else 0 end)',
            [...$title[1], ...$tag[1], ...$other[1]],
        ];
    }

    /**
     * @param  array{0: string, 1: list<mixed>}  $first
     * @param  array{0: string, 1: list<mixed>}  $second
     * @return array{0: string, 1: list<mixed>}
     */
    protected static function either(array $first, array $second): array
    {
        return ["(({$first[0]}) or ({$second[0]}))", [...$first[1], ...$second[1]]];
    }

    /**
     * A condition on the tags of the newest version (alias pt.name).
     *
     * @param  list<mixed>  $bindings
     * @return array{0: string, 1: list<mixed>}
     */
    protected static function publishedTag(string $condition, array $bindings): array
    {
        return [
            "exists (select 1 from jsonb_array_elements_text(case when jsonb_typeof(pv.snapshot->'tags') = 'array' then pv.snapshot->'tags' else '[]'::jsonb end) as pt(name) where {$condition})",
            $bindings,
        ];
    }

    /**
     * A condition on the draft tag links (alias tg.name), the company's own
     * tags only.
     *
     * @param  list<mixed>  $bindings
     * @return array{0: string, 1: list<mixed>}
     */
    protected static function draftTag(string $condition, array $bindings): array
    {
        return [
            "exists (select 1 from procedures_procedure_tag ptg join procedures_tags tg on tg.id = ptg.tag_id where ptg.procedure_id = procedures_procedures.id and tg.company_id = procedures_procedures.company_id and {$condition})",
            $bindings,
        ];
    }

    /**
     * A product of the newest version by name, the procedure's company's or
     * a shared one (D-SOP-6), as the read page shows them
     * (ProcedureDocument::productNames()).
     *
     * @return array{0: string, 1: list<mixed>}
     */
    protected static function publishedProduct(string $like): array
    {
        return [
            "exists (select 1 from products_products pp where pp.id in (select (x.id)::bigint from jsonb_array_elements_text(case when jsonb_typeof(pv.snapshot->'product_ids') = 'array' then pv.snapshot->'product_ids' else '[]'::jsonb end) as x(id) where x.id ~ '^[0-9]{1,18}$') and (pp.company_id = procedures_procedures.company_id or pp.company_id is null) and pp.name ilike ?)",
            [$like],
        ];
    }

    /**
     * A product of the draft links by name, the procedure's company's or a
     * shared one.
     *
     * @return array{0: string, 1: list<mixed>}
     */
    protected static function draftProduct(string $like): array
    {
        return [
            'exists (select 1 from procedures_procedure_product ppp join products_products pp on pp.id = ppp.product_id where ppp.procedure_id = procedures_procedures.id and (pp.company_id = procedures_procedures.company_id or pp.company_id is null) and pp.name ilike ?)',
            [$like],
        ];
    }

    /**
     * The folders to search in: the folder and those below it, else the
     * space's folders, else everywhere (null). Only the company's own
     * folders are walked, so an id of another company's folder finds nothing.
     *
     * @return ?list<int>
     */
    protected static function folderIds(int $companyId, ?int $folderId, ?int $spaceId): ?array
    {
        if ($folderId === null && $spaceId === null) {
            return null;
        }

        $folders = Folder::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->get(['id', 'parent_id', 'space_id']);

        if ($folderId !== null) {
            return $folders->contains('id', $folderId) ? Folder::subtreeIds($folders, $folderId) : [];
        }

        return $folders->where('space_id', $spaceId)->modelKeys();
    }
}
