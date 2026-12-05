<?php

namespace Systems365\Invoice\Filament\Widgets;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Systems365\Invoice\Filament\Overview\OverviewRegistry;

/**
 * "At a glance": the first thing on the Overview (user, 2026-11-11: when
 * someone logs in, the figures from every part at a glance, without
 * scrolling; on a phone, only what is needed).
 *
 * One widget holding each visible section's headline figures, two per
 * section, so the whole row fits the first screen on desktop (three across)
 * and on a phone (two across). Each section computes its own figures in its
 * own plugin (a headline widget registered through OverviewRegistry), so the
 * numbers match its detailed widgets and Invoices never names Sales or
 * Purchases.
 */
class OverviewHeadlineWidget extends StatsOverviewWidget
{
    // Every 5 minutes (user, 2026-11-13), never Filament's 5-second default:
    // that re-ran every dashboard query 12 times a minute (Sentry DEKAERP-11).
    // Livewire slows polling down in a hidden browser tab.
    protected ?string $pollingInterval = '300s';

    use InteractsWithPageFilters;

    protected static bool $isLazy = false;

    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return OverviewRegistry::visible() !== [];
    }

    public function getHeading(): ?string
    {
        return __('invoices::filament/pages/overview.headline.heading');
    }

    /**
     * When the open tab's period is empty but older records exist, say so
     * and when the latest is (U69, 2026-11-23). The period bar above is the
     * way to widen it. Each section answers for itself through its headline
     * widget's latestBeforePeriod(), so Invoices still names no other module.
     */
    public function getDescription(): ?string
    {
        $filters = $this->pageFilters ?? [];
        $chosen = (array) ($filters['sections'] ?? []);

        if (count($chosen) !== 1) {
            return null;
        }

        $class = OverviewRegistry::visible()[$chosen[0]]['headline'] ?? null;

        if ($class === null || ! method_exists($class, 'latestBeforePeriod')) {
            return null;
        }

        $latest = app($class)->latestBeforePeriod($filters);

        return $latest === null
            ? null
            : __('invoices::filament/pages/overview.headline.empty-period', ['date' => $latest->translatedFormat('j M Y')]);
    }

    protected function getColumns(): int|array
    {
        // Four across on desktop (user, 2026-11-11: three left the cards too
        // wide); the six figures then take two short rows.
        return ['default' => 2, 'lg' => 4];
    }

    protected function getStats(): array
    {
        $filters = $this->pageFilters ?? [];
        $chosen = (array) ($filters['sections'] ?? []);

        $stats = [];

        foreach (OverviewRegistry::visible() as $key => $section) {
            $class = $section['headline'] ?? null;

            if ($class === null || ($chosen !== [] && ! in_array($key, $chosen, true))) {
                continue;
            }

            array_push($stats, ...app($class)->headlineStats($filters));
        }

        return $stats;
    }
}
