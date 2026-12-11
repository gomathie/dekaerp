<?php

namespace Systems365\Security\Filament\Resources\CompanyResource\Pages;

use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Systems365\Security\CompanyAdminContributions;
use Systems365\Security\Filament\Resources\CompanyResource;
use Systems365\Security\Filament\Resources\CompanyResource\RelationManagers\BranchesRelationManager;
use Systems365\Security\Filament\Resources\CompanyResource\RelationManagers\UsersRelationManager;
use Systems365\Security\Services\CompanyProvisioningStatus;
use Systems365\Security\Services\SeatCapacityService;
use Systems365\Support\Filament\Resources\CompanyResource\Pages\ViewCompany as BaseViewCompany;
use Systems365\Support\Filament\Resources\CompanyResource\Schemas\CompanyInfolist;
use Systems365\Support\Filament\Resources\CompanyResource\Support\CompanySchemaRegistry;
use Systems365\Support\Models\Company;

/**
 * The company page installation staff work from (user-approved design,
 * 2026-12-10): status chips under the name and one tab per job (overview,
 * details, plan and billing, modules, users and logins, money, branches)
 * instead of one long page. Each plugin fills its own tab through
 * CompanySchemaRegistry's `page.*` infolist slots, so this page never names
 * Billing or Plugin Manager. Everyone else keeps the plain details page.
 */
class ViewCompany extends BaseViewCompany
{
    protected static string $resource = CompanyResource::class;

    protected const LANG = 'security::filament/resources/company-page';

    /**
     * Address of one tab of this page, for the Overview cards' links.
     */
    public static function tabUrl(Company $company, string $tab): string
    {
        return CompanyResource::getUrl('view', ['record' => $company, 'tab' => 'company-'.$tab]);
    }

    public function infolist(Schema $schema): Schema
    {
        if (! CompanyAdminContributions::administersInstallation()) {
            return parent::infolist($schema);
        }

        $record = $this->getRecord();
        $managerData = ['ownerRecord' => $record, 'pageClass' => static::class];

        return $schema
            ->columns(1)
            ->components([
                Tabs::make('company')
                    ->key('companyPageTabs')
                    ->persistTabInQueryString('tab')
                    ->contained(false)
                    ->tabs(array_values(array_filter([
                        $this->slotTab('overview', fn (array $cards): array => [Grid::make(['default' => 1, 'md' => 2])->schema($cards)]),
                        Tab::make(__(static::LANG.'.tabs.details'))->id('company-details')->schema(CompanyInfolist::components()),
                        $this->slotTab('billing'),
                        $this->slotTab('modules'),
                        Tab::make(__(static::LANG.'.tabs.people'))->id('company-people')->schema([
                            CompanyAdminContributions::administratorSection(),
                            Livewire::make(UsersRelationManager::class, $managerData)->key('companyPageUsers'),
                        ]),
                        $this->slotTab('money'),
                        Tab::make(__(static::LANG.'.tabs.branches'))->id('company-branches')->schema([
                            Livewire::make(BranchesRelationManager::class, $managerData)->key('companyPageBranches'),
                        ]),
                    ]))),
            ]);
    }

    /**
     * Staff see users and branches inside their tabs; the lists below the
     * page would show them twice.
     */
    public function getRelationManagers(): array
    {
        return CompanyAdminContributions::administersInstallation() ? [] : parent::getRelationManagers();
    }

    /**
     * State at a glance under the company name: active, account, where it
     * is, seats and setup. Plain text, escaped, as badges.
     */
    public function getSubheading(): string|Htmlable|null
    {
        if (! CompanyAdminContributions::administersInstallation()) {
            return parent::getSubheading();
        }

        $company = $this->getRecord();
        $seats = app(SeatCapacityService::class);
        $limit = $seats->limitFor($company);
        $status = app(CompanyProvisioningStatus::class)->status($company);

        $chips = [
            [$company->is_active ? __(static::LANG.'.chips.active') : __(static::LANG.'.chips.inactive'), $company->is_active ? 'success' : 'gray'],
            [$company->account_type === 'test' ? __(static::LANG.'.chips.test') : __(static::LANG.'.chips.commercial'), $company->account_type === 'test' ? 'info' : 'gray'],
            [collect([$company->country?->name, $company->currency?->code])->filter()->implode(' · '), 'gray'],
            [$limit === null
                ? __(static::LANG.'.chips.seats-unlimited', ['used' => $seats->usedSeats($company)])
                : __(static::LANG.'.chips.seats', ['used' => $seats->usedSeats($company), 'limit' => $limit]), 'gray'],
            [__('security::filament/resources/company.provisioning.statuses.'.$status), $status === CompanyProvisioningStatus::ACTIVE ? 'success' : 'warning'],
        ];

        return new HtmlString(view('security::company-chips', [
            'chips' => array_values(array_filter($chips, fn (array $chip): bool => filled($chip[0]))),
        ])->render());
    }

    /**
     * A tab filled by the plugins, left out when no plugin contributes to it
     * (a plugin switched off, or nothing to show this person).
     */
    protected function slotTab(string $slot, ?callable $wrap = null): ?Tab
    {
        if (! CompanySchemaRegistry::hasInfolistSlot('page.'.$slot)) {
            return null;
        }

        $components = CompanySchemaRegistry::renderInfolist('page.'.$slot);

        return Tab::make(__(static::LANG.'.tabs.'.$slot))
            ->id('company-'.$slot)
            ->schema($wrap ? $wrap($components) : $components);
    }
}
