<?php

namespace Systems365\Security\Filament\Resources\CompanyResource\RelationManagers;

use Illuminate\Database\Eloquent\Model;
use Systems365\Support\Filament\Resources\CompanyResource\RelationManagers\BranchesRelationManager as BaseBranchesRelationManager;

class BranchesRelationManager extends BaseBranchesRelationManager
{
    /**
     * Whoever may view the company may see its branches: the same policy
     * that opens the company page (security's CompanyPolicy::view, record
     * and assignment checked).
     *
     * Why (UF-042, 2026-12-12): Filament 5.12 checks a relation manager's
     * access when it mounts, including the copy embedded in the company
     * page's Branches tab. The default asks viewAny on the related model,
     * support's Company, whose permission (view_any_support_company) is
     * never generated because support's resource is not discovered, so
     * every company page answered 403, Super Admin included.
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('view', $ownerRecord) ?? false;
    }
}
