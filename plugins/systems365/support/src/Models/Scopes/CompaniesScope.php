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
                // UF-046a). withoutGlobalScopes() also counts a soft-deleted
                // company: with only its soft-delete scope left, a deleted
                // company's accounts looked shared and reached every company
                // (Blue Springs, 2027-01-02, Sentry DEKAERP-36).
                ->orWhereDoesntHave($relation, fn (Builder $related) => $related->withoutGlobalScopes());
        });
    }
}
