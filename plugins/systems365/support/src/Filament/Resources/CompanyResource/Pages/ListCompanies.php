<?php

namespace Systems365\Support\Filament\Resources\CompanyResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Systems365\Support\Filament\Resources\CompanyResource;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Scopes\AllowedCompanyScope;

class ListCompanies extends ListRecords
{
    protected static string $resource = CompanyResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make(__('support::filament/resources/company/pages/list-company.tabs.all'))
                ->badge(Company::withoutGlobalScope(AllowedCompanyScope::class)->count()),
            'archived' => Tab::make(__('support::filament/resources/company/pages/list-company.tabs.archived'))
                ->badge(Company::withoutGlobalScope(AllowedCompanyScope::class)->onlyTrashed()->count())
                ->modifyQueryUsing(function ($query) {
                    return $query->onlyTrashed();
                }),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->icon('heroicon-o-plus-circle')
                ->label(__('support::filament/resources/company/pages/list-company.header-actions.create.label')),
        ];
    }
}
