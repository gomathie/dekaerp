<?php

namespace Systems365\Assistant\Support;

use Illuminate\Support\Facades\Route;
use Systems365\Assistant\Ai\Tools\SearchGuide;
use Systems365\Procedure\Enums\ProcedureState;
use Systems365\Procedure\Filament\Clusters\Procedures\Pages\ReadProcedure;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Version;
use Systems365\Procedure\Services\ProcedureSearch;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;

/**
 * A company's own procedures in Deka AI (plan 12 Task 9, D-SOP-12). The one
 * place that decides who may be shown them and what is read of them, for the
 * two tools and for the answer given without AI.
 *
 * - Only for a person who may read procedures in that company, judged by
 *   ProceduresAccess (grant, membership, permission), never by a menu.
 * - Only published procedures, and only their newest version's snapshot: the
 *   Procedure row's own columns are the draft, which may not be ready or not
 *   meant for everyone.
 * - The company is an explicit filter past the scopes: two clients work in
 *   the same trade, and "All companies" mode lifts the scope.
 *
 * Procedures is optional here, so nothing is touched before mayRead().
 */
class ProcedureAnswers
{
    public const SOURCE_KIND = 'procedure';

    public const MAX_RESULTS = 5;

    /** Procedures is switched on for the company. */
    public static function enabledFor(?int $companyId): bool
    {
        return class_exists(ProceduresAccess::class) && ProceduresAccess::enabledFor($companyId);
    }

    public static function mayRead(User $user, int $companyId): bool
    {
        return static::enabledFor($companyId) && ProceduresAccess::mayRead($user, $companyId);
    }

    /**
     * Published procedures that match a question, best first. All the words
     * first; when no procedure holds them all (a question carries words no
     * procedure does), those that hold at least half of them, and two.
     *
     * @return list<array{id: int, title: string, summary: string}>
     */
    public static function find(User $user, int $companyId, string $question): array
    {
        if (! static::mayRead($user, $companyId)) {
            return [];
        }

        $ids = ProcedureSearch::search($companyId, $question)->modelKeys();
        $words = array_slice(SearchGuide::words($question), 0, ProcedureSearch::MAX_WORDS);

        if ($ids === [] && $words !== []) {
            $ids = ProcedureSearch::search($companyId, implode(' ', $words))->modelKeys();
        }

        if ($ids === [] && count($words) > 2) {
            $hits = [];

            foreach ($words as $word) {
                foreach (ProcedureSearch::search($companyId, $word)->modelKeys() as $id) {
                    $hits[$id] = ($hits[$id] ?? 0) + 1;
                }
            }

            $needed = max(2, (int) ceil(count($words) / 2));
            $hits = array_filter($hits, fn (int $count): bool => $count >= $needed);
            arsort($hits);
            $ids = array_keys($hits);
        }

        $found = [];

        foreach (array_slice($ids, 0, self::MAX_RESULTS) as $id) {
            $version = static::published((int) $id, $companyId)?->currentVersion();

            if ($version instanceof Version) {
                $found[] = [
                    'id'      => (int) $id,
                    'title'   => (string) ($version->snapshot['title'] ?? ''),
                    'summary' => (string) ($version->snapshot['summary'] ?? ''),
                ];
            }
        }

        return $found;
    }

    /**
     * A published procedure of this company, or null: a draft, an archived
     * one, another company's and a missing id all look the same.
     */
    public static function published(int $id, int $companyId): ?Procedure
    {
        return Procedure::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('state', ProcedureState::PUBLISHED->value)
            ->whereKey($id)
            ->first();
    }

    /**
     * The read page, which judges the person again; null when its route was
     * not registered (a link without this check took dashboards down once).
     */
    public static function url(int $id): ?string
    {
        return Route::has(ReadProcedure::getRouteName()) ? ReadProcedure::getUrl(['procedure' => $id]) : null;
    }

    /**
     * Matching procedures as answer sources (title and our own link).
     *
     * @param  list<array{id: int, title: string, summary: string}>  $procedures
     * @return list<array{title: string, url: string, kind: string}>
     */
    public static function sources(array $procedures): array
    {
        $sources = [];

        foreach ($procedures as $procedure) {
            if ($url = static::url($procedure['id'])) {
                $sources[] = ['title' => $procedure['title'], 'url' => $url, 'kind' => self::SOURCE_KIND];
            }
        }

        return $sources;
    }
}
