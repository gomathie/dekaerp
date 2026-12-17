<?php

namespace Systems365\Procedure\Filament\Clusters;

use Filament\Clusters\Cluster;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;

class Procedures extends Cluster
{
    protected static ?string $slug = 'procedures';

    /**
     * Off the menu until the library and read pages exist (plan 14 Task 5):
     * until then the cluster has nothing a reader could open.
     */
    protected static bool $shouldRegisterNavigation = false;

    /**
     * The company's grant, then read access in the current company.
     * ProceduresAccess is the one rule; a cluster has no Shield permission
     * of its own (it is excluded in config/filament-shield.php).
     *
     * And at least one page or resource inside it must be open to this
     * person: otherwise /admin/procedures opens an empty cluster (today
     * every resource inside refuses until Tasks 5 and 8).
     */
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && ProceduresAccess::enabledForCurrent()
            && ProceduresAccess::mayRead($user, ProceduresAccess::currentCompanyId())
            && static::canAccessClusteredComponents();
    }

    public static function getNavigationLabel(): string
    {
        return __('procedures::procedures.navigation.title');
    }
}
