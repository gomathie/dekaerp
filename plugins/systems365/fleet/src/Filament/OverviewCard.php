<?php

namespace Systems365\Fleet\Filament;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Systems365\Fleet\Enums\BookingState;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\DocumentResource;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource;
use Systems365\Fleet\Services\DocumentChecker;
use Systems365\Fleet\Services\TelematicsPositions;
use Systems365\Fleet\Services\VehicleBookingService;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Filament\DashboardTrend;
use Systems365\Support\Services\CompanyContext;

/**
 * The Fleet card on the Overview and its Needs attention items (Fleet plan
 * B6): requests waiting, vehicles out now, late returns, and (VB12)
 * vehicles GPS saw moving with no booking or trip.
 *
 * Only for someone who reviews or manages bookings in the current company
 * (`VehicleBookingService::mayReview()`, membership and the Fleet switch
 * first): the figures are about other people's bookings. Counts come from
 * `VehicleBookingResource::getEloquentQuery()` narrowed to the current
 * company, the same rows the bookings list shows, so a figure and the list
 * it links to never disagree and another company is never counted.
 */
class OverviewCard
{
    protected const LANG = 'fleet::filament/overview-card';

    public static function visible(): bool
    {
        $user = auth()->user();
        $companyId = app(CompanyContext::class)->currentId();

        return $user instanceof User && $companyId !== null
            && app(VehicleBookingService::class)->mayReview($user, (int) $companyId);
    }

    /**
     * @return array<string, mixed>
     */
    public static function data(): array
    {
        $waiting = static::waiting();
        $out = static::bookings()->where('state', BookingState::IN_USE)->count();
        $late = static::late();

        return [
            'label' => __(self::LANG.'.label'),
            'url'   => VehicleBookingResource::getUrl('index'),
            'items' => [
                ['label' => __(self::LANG.'.waiting'), 'value' => number_format($waiting), 'tone' => $waiting > 0 ? 'warning' : null],
                ['label' => __(self::LANG.'.out'), 'value' => number_format($out)],
                ['label' => __(self::LANG.'.late'), 'value' => number_format($late), 'tone' => $late > 0 ? 'danger' : null],
            ],
            // Bookings picked up each month: the car actually went out.
            'chart' => fn (): ?array => DashboardTrend::chart(
                __(self::LANG.'.chart-title'),
                fn (Carbon $start, Carbon $end): int => static::bookings()
                    ->whereIn('state', [BookingState::IN_USE, BookingState::RETURNED])
                    ->whereBetween('checked_out_at', [$start, $end])
                    ->count(),
                fn (float $total): string => trans_choice(self::LANG.'.chart-total', (int) $total, ['count' => number_format($total)]),
            ),
        ];
    }

    /**
     * @return list<array{key: string, label: string, count: int, url: ?string, tone: string}>
     */
    public static function attention(): array
    {
        $items = static::documentAttention();

        if (! static::visible()) {
            return $items;
        }

        $waiting = static::waiting();
        $late = static::late();
        $moved = app(TelematicsPositions::class)->vehiclesWithoutCover((int) app(CompanyContext::class)->currentId());

        $items = [
            ...$items,
            [
                'key'   => 'vehicle_bookings_waiting',
                'label' => trans_choice(self::LANG.'.attention-waiting', $waiting, ['count' => $waiting]),
                'count' => $waiting,
                'url'   => VehicleBookingResource::getUrl('index', ['tab' => 'review']),
                'tone'  => 'warning',
            ],
            [
                'key'   => 'vehicle_returns_late',
                'label' => trans_choice(self::LANG.'.attention-late', $late, ['count' => $late]),
                'count' => $late,
                'url'   => VehicleBookingResource::getUrl('index', ['tab' => 'all']),
                'tone'  => 'danger',
            ],
        ];

        // VB12 (decided 2026-12-15): GPS shows a vehicle moving while no
        // booking or trip covered it. A warning only, never a block, and only
        // for booking reviewers of this company (visible() above). Listed
        // only when there is one: most companies have no GPS at all.
        if ($moved > 0) {
            $items[] = [
                'key'   => 'vehicles_moved_unbooked',
                'label' => trans_choice(self::LANG.'.attention-moved', $moved, ['count' => $moved]),
                'count' => $moved,
                'url'   => VehicleResource::getUrl('index'),
                'tone'  => 'warning',
            ];
        }

        return $items;
    }

    /**
     * Expired and expiring vehicle and driver papers (Logistics plan WP-14),
     * for whoever may list documents in the current company with Fleet on:
     * the same rule as the documents list the items open.
     */
    public static function documentsVisible(): bool
    {
        $companyId = app(CompanyContext::class)->currentId();

        return $companyId !== null
            && FleetAccess::enabledFor((int) $companyId)
            && (bool) auth()->user()?->can('view_any_fleet_document');
    }

    /**
     * @return list<array{key: string, label: string, count: int, url: ?string, tone: string}>
     */
    protected static function documentAttention(): array
    {
        if (! static::documentsVisible()) {
            return [];
        }

        $summary = app(DocumentChecker::class)->summary((int) app(CompanyContext::class)->currentId());

        return [
            [
                'key'   => 'fleet_documents_expired',
                'label' => trans_choice('fleet::records.overview.expired', $summary['expired'], ['count' => $summary['expired']]),
                'count' => $summary['expired'],
                'url'   => DocumentResource::getUrl('index', ['filters' => ['attention' => ['value' => '1']]]),
                'tone'  => 'danger',
            ],
            [
                'key'   => 'fleet_documents_expiring',
                'label' => trans_choice('fleet::records.overview.expiring', $summary['expiring'], ['count' => $summary['expiring']]),
                'count' => $summary['expiring'],
                'url'   => DocumentResource::getUrl('index', ['filters' => ['attention' => ['value' => '0']]]),
                'tone'  => 'warning',
            ],
        ];
    }

    /**
     * Requests someone else made, as on the list's "To review" tab: nobody
     * is asked to decide their own.
     */
    protected static function waiting(): int
    {
        return static::bookings()
            ->where('state', BookingState::REQUESTED)
            ->where('requester_id', '!=', (int) auth()->id())
            ->count();
    }

    /**
     * Out past the booking's end, whether or not the notice went yet.
     */
    protected static function late(): int
    {
        return static::bookings()
            ->where('state', BookingState::IN_USE)
            ->where('ends_at', '<', now())
            ->count();
    }

    protected static function bookings(): Builder
    {
        return VehicleBookingResource::getEloquentQuery()
            ->where('company_id', (int) app(CompanyContext::class)->currentId());
    }
}
