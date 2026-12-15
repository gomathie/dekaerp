<?php

namespace Systems365\Fleet\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Systems365\Fleet\Services\DocumentChecker;
use Systems365\Fleet\Support\FleetAccess;

/**
 * Expired papers, papers expiring within the company's alert window, and
 * vehicles or drivers with nothing on file (Logistics plan WP-14), at the
 * top of the documents list.
 *
 * Shown to whoever may list documents, in a company with Fleet on: the same
 * rule as the list under it, so the figures never show more than the rows.
 * No Shield widget permission of its own (the WP-14 spec named one): a
 * second permission for the same rows would let the two disagree. Counts
 * come from DocumentChecker::summary(), under CompanyScope.
 */
class ExpiringDocumentsWidget extends BaseWidget
{
    // At most every 5 minutes (dashboard plan DB-6): Filament's 5-second
    // default re-ran every query of every open page.
    protected ?string $pollingInterval = '300s';

    protected const LANG = 'fleet::records.widget';

    public static function canView(): bool
    {
        return FleetAccess::enabledForCurrent()
            && (bool) auth()->user()?->can('view_any_fleet_document');
    }

    protected function getStats(): array
    {
        $summary = app(DocumentChecker::class)->summary();

        return [
            Stat::make(__(self::LANG.'.expired'), $summary['expired'])
                ->description(__(self::LANG.'.expired-description'))
                ->icon('heroicon-o-exclamation-triangle')
                ->color($summary['expired'] > 0 ? 'danger' : 'gray'),
            Stat::make(__(self::LANG.'.expiring'), $summary['expiring'])
                ->description(__(self::LANG.'.expiring-description'))
                ->icon('heroicon-o-clock')
                ->color($summary['expiring'] > 0 ? 'warning' : 'gray'),
            Stat::make(__(self::LANG.'.missing'), $summary['missing'])
                ->description(__(self::LANG.'.missing-description'))
                ->icon('heroicon-o-document-minus')
                ->color('gray'),
        ];
    }
}
