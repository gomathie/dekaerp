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
        return __('procedures::procedures.navigation.title');
    }
}
