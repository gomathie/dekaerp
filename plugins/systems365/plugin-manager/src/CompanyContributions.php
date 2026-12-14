<?php

namespace Systems365\PluginManager;

use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Services\PluginEntitlementService;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Security\Filament\Resources\CompanyResource\Pages\ViewCompany;
use Systems365\Security\Models\User;
use Systems365\Support\Filament\Resources\CompanyResource\Support\CompanyOverviewCard;
use Systems365\Support\Filament\Resources\CompanyResource\Support\CompanySchemaRegistry;
use Systems365\Support\Models\Company;

/**
 * Per-company module grants, shown while editing a company.
 *
 * The same `company_plugin` rows the "Companies" action on the Plugins page
 * manages, reached from the other side: open a company and decide which modules
 * it may use (user, 2026-10-23, comparing it to modules on a PILOT account).
 * One pivot, two views - deliberately not a second mechanism.
 *
 * Contributed through CompanySchemaRegistry rather than edited into
 * support's CompanyResource, because `support` is the base plugin and must not
 * reference Plugin Manager, which depends on it.
 *
 * Registered from PluginManagerServiceProvider.
 */
class CompanyContributions
{
    /**
     * Contributions accumulate, so this must only ever land once.
     *
     * packageBooted() is not guaranteed to run a single time per process: the
     * install flow and the test bootstrapper both re-boot plugin providers, and
     * the schema registry is static with no reset. Without this guard the
     * section is contributed again on each boot and the company form grows a
     * duplicate copy of it.
     */
    protected static bool $registered = false;

    public static function register(): void
    {
        if (static::$registered) {
            return;
        }

        static::$registered = true;

        CompanySchemaRegistry::form('main.after', fn () => [static::modulesSection()]);

        // The companies list (user-approved design, 2026-12-10): modules
        // last, after account (10), plan (20) and users (30).
        CompanySchemaRegistry::table('columns', fn (): array => [static::modulesColumn()], 40);

        // The staff company page (user-approved design, 2026-12-10): a
        // Modules tab, and its card second on Overview.
        CompanySchemaRegistry::infolist('page.modules', fn (): array => [static::modulesPanel()], 10);
        CompanySchemaRegistry::infolist('page.overview', fn (): array => [static::modulesCard()], 20);
    }

    protected static function modulesCard(): Section
    {
        $lang = 'plugin-manager::filament/contributions/company.page';

        return CompanyOverviewCard::make(
            'modules',
            __($lang.'.heading'),
            fn (Company $record): string => __($lang.'.card-title', [
                'count' => PluginAccess::countFor((int) $record->getKey()),
                'total' => static::installedModules()->count(),
            ]),
            fn (Company $record): string => static::installedModules()->only(static::grantedPluginIds($record))->take(5)->implode(', ') ?: __($lang.'.none'),
            __($lang.'.card-cta'),
            fn (Company $record): string => ViewCompany::tabUrl($record, 'modules'),
        )->visible(fn (): bool => static::administersInstallation());
    }

    /**
     * The modules the company may use, and a dialog to change them. The
     * dialog saves through syncGrants(), the edit form's own path, so the
     * dependency refusal and the plan rules are the same on both pages.
     */
    protected static function modulesPanel(): Section
    {
        $lang = 'plugin-manager::filament/contributions/company.page';

        return Section::make(__($lang.'.heading'))
            ->description(__($lang.'.description'))
            ->icon('heroicon-o-puzzle-piece')
            ->visible(fn (): bool => static::administersInstallation())
            ->schema([
                Actions::make([Action::make('changeCompanyModules')
                    ->label(__($lang.'.change'))
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->modalHeading(__($lang.'.change'))
                    ->modalDescription(__($lang.'.change-description'))
                    ->fillForm(fn (Company $record): array => ['modules' => static::grantedPluginIds($record)])
                    ->schema([
                        CheckboxList::make('modules')
                            ->hiddenLabel()
                            ->columns(2)
                            ->bulkToggleable()
                            ->options(fn (): array => static::installedModules()->all()),
                    ])
                    ->action(function (array $data, Company $record, Action $action) use ($lang): void {
                        // Fail closed: syncGrants() returns quietly for anyone
                        // else, which would report a save that never happened.
                        if (! static::administersInstallation()) {
                            abort(403);
                        }

                        $before = static::grantedPluginIds($record);

                        try {
                            static::syncGrants($record, array_map('intval', (array) ($data['modules'] ?? [])));
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->danger()
                                ->title((string) collect($exception->errors())->flatten()->first())
                                ->send();

                            $action->halt();
                        }

                        PluginAccess::flush();

                        Notification::make()->success()->title(__($lang.'.saved'))
                            ->body(static::switchOnReminder($before, static::grantedPluginIds($record)))
                            ->send();
                    })])->key('companyModules'),
                TextEntry::make('company_modules_on')
                    ->label(__($lang.'.on'))
                    ->state(fn (Company $record): array => static::installedModules()->only(static::grantedPluginIds($record))->values()->all())
                    ->badge()
                    ->color('success')
                    ->placeholder(__($lang.'.none')),
                TextEntry::make('company_modules_off')
                    ->label(__($lang.'.off'))
                    ->state(fn (Company $record): array => static::installedModules()->except(static::grantedPluginIds($record))->values()->all())
                    ->badge()
                    ->color('gray')
                    ->placeholder('—'),
            ]);
    }

    /**
     * Installed modules by id, with readable names (U24), read once per
     * request.
     *
     * @return Collection<int, string>
     */
    protected static function installedModules(): Collection
    {
        return once(fn () => Plugin::query()
            ->where('is_installed', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->map(fn (string $name): string => Str::headline($name)));
    }

    /**
     * U141: a newly granted module that has its own per-company switch stays
     * off until someone switches it on, so after the grant the administrator
     * saw only Configuration and thought the grant had failed. Name those
     * modules and the next step. The list is the one the install notice uses
     * (`switched_on_per_company`), so no module is named here.
     *
     * @param  array<int, int>  $before
     * @param  array<int, int>  $after
     */
    public static function switchOnReminder(array $before, array $after): ?string
    {
        $switched = (array) config('plugin-manager.switched_on_per_company', []);

        $names = Plugin::query()
            ->whereIn('id', array_diff($after, $before))
            ->whereIn('name', $switched)
            ->orderBy('name')
            ->pluck('name')
            ->map(fn (string $name): string => Str::headline($name));

        if ($names->isEmpty()) {
            return null;
        }

        return __('plugin-manager::filament/contributions/company.page.switch-on', ['modules' => $names->join(', ')]);
    }

    /**
     * How many of the installed modules the company may use. Shown to the
     * same people as the modules section: who cannot change the grants has
     * no use for the count.
     */
    protected static function modulesColumn(): TextColumn
    {
        return TextColumn::make('granted_modules')
            ->label(__('plugin-manager::filament/contributions/company.list.modules'))
            ->visible(fn (): bool => static::administersInstallation())
            ->alignEnd()
            ->state(fn (Company $record): string => __('plugin-manager::filament/contributions/company.list.count', [
                'count' => PluginAccess::countFor((int) $record->getKey()),
                'total' => static::installedModules()->count(),
            ]));
    }

    protected static function modulesSection(): Section
    {
        return Section::make(__('plugin-manager::filament/contributions/company.modules.title'))
            ->description(__('plugin-manager::filament/contributions/company.modules.description'))
            ->icon('heroicon-o-puzzle-piece')
            ->visible(fn (): bool => static::administersInstallation())
            ->schema([
                CheckboxList::make('company_modules')
                    ->hiddenLabel()
                    ->columns(2)
                    ->bulkToggleable()
                    // Readable names ("Time Off"), not package keys ("time-off") (U24).
                    ->options(fn (): array => Plugin::query()
                        ->where('is_installed', true)
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->map(fn (string $name): string => Str::headline($name))
                        ->all())
                    // Not a column on companies, so it must never be dehydrated
                    // into the model's attributes.
                    ->dehydrated(false)
                    // U124 (CR-6 check, 2026-12-03): a new company starts with
                    // every installed module ticked, the set it is provisioned
                    // with. Empty boxes created a company that could do nothing.
                    // Choosing a plan replaces this with the plan's modules.
                    ->default(fn (): array => Plugin::query()->where('is_installed', true)->pluck('id')->map(fn ($id): int => (int) $id)->all())
                    ->loadStateFromRelationshipsUsing(function (CheckboxList $component, ?Company $record): void {
                        $component->state($record ? static::grantedPluginIds($record) : []);
                    })
                    // Refused here, before anything saves: the edit page saves the
                    // company first and its relationships second, outside a
                    // transaction, so a refusal raised by the write itself left the
                    // company saved, the modules unchanged and the message on no
                    // field. Edit only - on create nothing was shown to untick.
                    ->rule(fn (?Company $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        if (! $record || ! static::administersInstallation()) {
                            return;
                        }

                        try {
                            app(PluginEntitlementService::class)->assertCanSyncForCompany($record, (array) $value);
                        } catch (ValidationException $exception) {
                            $fail((string) collect($exception->errors())->flatten()->first());
                        }
                    })
                    ->saveRelationshipsUsing(function (?Company $record, array $state): void {
                        if (! $record) {
                            return;
                        }

                        // A new company was just provisioned with the default set,
                        // which the form never showed. Its unticked boxes mean "not
                        // chosen", so the choice is closed over its dependencies
                        // rather than read as revoking a dependency it needs.
                        if ($record->wasRecentlyCreated) {
                            $state = app(PluginEntitlementService::class)->withDependenciesOf($state);
                        }

                        static::syncGrants($record, $state);
                    }),
            ]);
    }

    /**
     * Who may decide a company's modules.
     *
     * Entitlement is an installation-level decision (D-SAAS-06): Super Admin
     * only, so neither a Company Admin nor Multi-Company Admin staff can grant
     * a module. Filament does not save a hidden component, and the write
     * re-checks anyway because the super-admin Gate::before skips policies.
     */
    protected static function administersInstallation(): bool
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return false;
        }

        return $user->isSuperAdmin();
    }

    /**
     * @return array<int, int>
     */
    protected static function grantedPluginIds(Company $company): array
    {
        return DB::table('company_plugin')
            ->where('company_id', $company->getKey())
            ->pluck('plugin_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * Replace a company's grants with the given installed plugin ids.
     *
     * Public because it is the operation, not an implementation detail of the
     * form: it carries its own authorization check, so any caller gets the same
     * answer the form does. The write itself - dependency closure, revocation
     * guard, transaction, audit - belongs to PluginEntitlementService.
     *
     * An unauthorized caller is refused silently rather than by exception: this
     * runs inside a Filament save, and an exception there would surface as a
     * broken form for someone who simply cannot see the section.
     *
     * @param  array<int, mixed>  $pluginIds
     */
    public static function syncGrants(Company $company, array $pluginIds): void
    {
        if (! static::administersInstallation()) {
            return;
        }

        app(PluginEntitlementService::class)->syncForCompany($company, $pluginIds);
    }
}
