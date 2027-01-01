<?php

namespace Systems365\Support\Filament\Contributions;

use Closure;
use Illuminate\Support\Carbon;
use Systems365\Support\Services\CompanyContext;
use Throwable;

/**
 * The mobile app's owner Home blocks beside today's money (app agent,
 * 2026-12-26: "water factory, gate, trucks and trips, each next to
 * yesterday"), sent on `GET dashboard/today`.
 *
 * In `support` because Water factory and Logistics do not depend on
 * Invoices, which owns that endpoint; each module registers its own block
 * here with its own web rule and visibility, and support never names one.
 *
 * A block is sent only when its module says the person may see it in the
 * request's company, and only to a member of that company (or installation
 * staff, CompanyContext::mayWriteTo()): a global role is true for every
 * company id, so membership is the tenant boundary. A hidden block is
 * absent, never zeros, so the app hides it. A block whose query fails is
 * reported and left out, so one module's fault never empties Home.
 *
 * Keyed, so a second packageBooted() replaces rather than duplicates.
 */
class HomeBlockRegistry
{
    /**
     * @var array<string, array{sort: int, visible: Closure, data: Closure}>
     */
    protected static array $blocks = [];

    /**
     * @param  Closure(int): bool  $visible  the module's web rule for this company (switch, page or widget permission)
     * @param  Closure(int, Carbon, Carbon): array<string, mixed>  $data  company id, start of today, start of yesterday
     */
    public static function block(string $key, Closure $visible, Closure $data, int $sort = 0): void
    {
        static::$blocks[$key] = ['sort' => $sort, 'visible' => $visible, 'data' => $data];
    }

    /**
     * The blocks this person may see in this company, keyed by the app's names.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function for(int $companyId, Carbon $today, Carbon $yesterday): array
    {
        if (! app(CompanyContext::class)->mayWriteTo($companyId)) {
            return [];
        }

        $blocks = static::$blocks;

        uasort($blocks, fn (array $a, array $b): int => $a['sort'] <=> $b['sort']);

        $result = [];

        foreach ($blocks as $key => $block) {
            try {
                if (($block['visible'])($companyId)) {
                    $result[$key] = ($block['data'])($companyId, $today->copy()->startOfDay(), $yesterday->copy()->startOfDay());
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $result;
    }

    public static function forget(string $key): void
    {
        unset(static::$blocks[$key]);
    }

    public static function flush(): void
    {
        static::$blocks = [];
    }
}
