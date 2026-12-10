<?php

namespace Systems365\PlatformBilling\Filament\Clusters;

use Filament\Clusters\Cluster;
use Systems365\Security\Models\User;
use Systems365\Support\Enums\NavigationGroup;

class Billing extends Cluster
{
    protected static ?string $slug = 'billing';

    /**
     * After the Settings cluster (1000). The sidebar's Settings entry opens
     * the first item of its group; at 90 that was Billing › Plans, and a
     * Super Admin could no longer find Companies, modules or impersonation
     * (production, 2026-12-10). Do not move Billing ahead of Settings.
     */
    protected static ?int $navigationSort = 1010;

    /**
     * Platform billing is not a company module. A module check would open
     * this cluster to every user of an entitled company. Trial days and the
     * commercial switch stay on the company form, where an assigned
     * Multi-Company Admin is allowed. Plans and subscriptions are Super Admin.
     */
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->is_active && $user->isSuperAdmin();
    }

    public static function getNavigationLabel(): string
    {
        return __('platform-billing::filament/billing.cluster');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Setting;
    }
}
