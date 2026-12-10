<?php

namespace Systems365\Security\Filament\Resources\CompanyResource\Pages;

use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Security\CompanyAdminContributions;
use Systems365\Security\Filament\Resources\CompanyResource;
use Systems365\Security\Services\CompanyProvisioningStatus;
use Systems365\Support\Filament\Resources\CompanyResource\Pages\ListCompanies as BaseListCompanies;

class ListCompanies extends BaseListCompanies
{
    protected static string $resource = CompanyResource::class;

    /**
     * Installation staff get the tabs of the approved list design
     * (2026-12-10): commercial, test and "needs attention" with their
     * counts, in place of a row of summary cards. Everyone else keeps the
     * base tabs. Counts come from the resource's own query, so a
     * Multi-Company Admin counts only the companies assigned to them.
     */
    public function getTabs(): array
    {
        if (! CompanyAdminContributions::administersInstallation()) {
            return parent::getTabs();
        }

        $lang = 'security::filament/resources/company-list.tabs';
        $listed = fn (): Builder => CompanyResource::getEloquentQuery();
        $attention = $this->companiesNeedingAttention();

        return [
            'all' => Tab::make(__($lang.'.all'))
                ->badge($listed()->count()),
            'commercial' => Tab::make(__($lang.'.commercial'))
                ->badge($listed()->where('account_type', '!=', 'test')->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('account_type', '!=', 'test')),
            'test' => Tab::make(__($lang.'.test'))
                ->badge($listed()->where('account_type', 'test')->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('account_type', 'test')),
            'attention' => Tab::make(__($lang.'.attention'))
                ->badge(count($attention) ?: null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('companies.id', $attention)),
            'archived' => Tab::make(__($lang.'.archived'))
                ->badge($listed()->onlyTrashed()->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->onlyTrashed()),
        ];
    }

    /**
     * Open companies nobody can run yet (no administrator, or an invitation
     * pending or lapsed), plus test companies whose test has ended. The
     * provisioning rule is CompanyProvisioningStatus, the same one as the
     * list's status column and filter.
     *
     * @return array<int, int>
     */
    protected function companiesNeedingAttention(): array
    {
        return once(function (): array {
            $open = CompanyResource::getEloquentQuery()->where('is_active', true)->get();

            $unprovisioned = app(CompanyProvisioningStatus::class)->idsWithStatus($open, [
                CompanyProvisioningStatus::INVITED,
                CompanyProvisioningStatus::EXPIRED,
                CompanyProvisioningStatus::NO_ADMINISTRATOR,
            ]);

            $testEnded = $open
                ->filter(fn ($company): bool => $company->account_type === 'test' && $company->test_ends_at?->isPast())
                ->map(fn ($company): int => (int) $company->getKey())
                ->all();

            return array_values(array_unique([...$unprovisioned, ...$testEnded]));
        });
    }
}
