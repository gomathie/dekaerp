<?php

namespace Systems365\Procedure\Filament\Clusters;

use Filament\Clusters\Cluster;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Enums\NavigationGroup;

class Procedures extends Cluster
{
    protected static ?string $slug = 'procedures';

    protected static ?int $navigationSort = 1;

    /**
     * The company's grant, then read access in the current company.
     * ProceduresAccess is the one rule; a cluster has no Shield permission
     * of its own (it is excluded in config/filament-shield.php).
     *
     * And at least one page or resource inside it must be open to this
     * person: otherwise /admin/procedures opens an empty cluster. Since
     * Task 5 the Library opens for every reader.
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

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Procedures;
    }
}
