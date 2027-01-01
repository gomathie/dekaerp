<?php

namespace Systems365\Support\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Systems365\Support\Services\CompanyContext;

class CompaniesScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return;
        }

        $context = app(CompanyContext::class);

        if (! $context->internalUser()) {
            return;
        }

        if ($context->bypassed()) {
            return;
        }

        $ids = $context->activeIds();

        $relation = method_exists($model, 'companyScopeRelation')
            ? $model->companyScopeRelation()
            : 'companies';

        $builder->where(function (Builder $query) use ($ids, $relation) {
            $query->whereHas($relation, fn (Builder $related) => $related->whereIn('companies.id', $ids))
                // A record is shared only when it has no company at all. The
                // companies subquery is itself narrowed to the user's own
                // memberships (AllowedCompanyScope), so without lifting it an
                // account linked only to another client's company looked
                // unlinked and was offered to everyone (upstream #1894/#1883,
                // UF-046a).
                ->orWhereDoesntHave($relation, fn (Builder $related) => $related->withoutGlobalScope(AllowedCompanyScope::class));
        });
    }
}
