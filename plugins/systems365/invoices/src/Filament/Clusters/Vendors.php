<?php

namespace Systems365\Invoice\Filament\Clusters;

use Filament\Clusters\Cluster;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Enums\NavigationGroup;

class Vendors extends Cluster
{
    protected static ?string $slug = 'invoices/vendors';

    /**
     * Its own sidebar module, "Expenditure" (TRACE365, user 2026-11-30:
     * money spent is not purchasing; bills and expenses leave the Purchase
     * menu). *Superseded:* under Purchase as "Bills" when the company had
     * Purchases (v1.16.1, 2026-11-22), else in the Invoices group.
     */
    public static function getNavigationLabel(): string
    {
        return __('invoices::filament/clusters/vendors.navigation.in-purchases');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Expenditure;
    }

    public static function getNavigationSort(): ?int
    {
        return 2;
    }

    public static function canAccess(): bool
    {
        return PluginEntitlement::enabledForCurrent('invoices');
    }

    /** Purchases depends on Invoices, so this asks the module switch, not Purchases' code. */
    public static function shownUnderPurchases(): bool
    {
        return Package::isPluginInstalled('purchases') && PluginEntitlement::enabledForCurrent('purchases');
    }
}
