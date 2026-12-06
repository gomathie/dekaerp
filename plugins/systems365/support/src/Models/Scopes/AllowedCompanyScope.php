<?php

namespace Systems365\Support\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Systems365\Security\Services\TenantRoleResolver;
use Systems365\Support\Services\CompanyContext;

class AllowedCompanyScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return;
        }

        $context = app(CompanyContext::class);

        $user = $context->internalUser();

        if (! $user) {
            return;
        }

        if ($context->seesAllCompanies()) {
            return;
        }

        // Read once per request (Sentry DEKAERP-1Q: one query per company
        // lookup on a form). Cleared on any membership write.
        $ids = app(TenantRoleResolver::class)->membershipIds($user);

        $builder->whereIn($model->getTable().'.id', $ids);
    }
}
