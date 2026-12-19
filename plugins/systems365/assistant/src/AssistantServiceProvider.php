<?php

namespace Systems365\Assistant;

use Filament\Panel;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Systems365\Assistant\Console\Commands\EvaluateAnswers;
use Systems365\Assistant\Console\Commands\PruneConversations;
use Systems365\Assistant\Livewire\AskDekaPanel;
use Systems365\Assistant\Support\AssistantAccess;
use Systems365\PluginManager\Console\Commands\InstallCommand;
use Systems365\PluginManager\Console\Commands\UninstallCommand;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;
use Systems365\Security\Models\Permission;
use Systems365\Security\PermissionRegistrar as ForkPermissionRegistrar;
use Systems365\Security\Services\RoleTemplateProvisioner;

/**
 * Ask DEKA, the in-app assistant (plan docs/planned/02-help-assistant-plan.md).
 *
 * A module like any other: installed once, granted per company, then switched
 * on by the company itself on Ask DEKA settings. Nothing is sent to an AI
 * provider until all three are true (AssistantAccess).
 */
class AssistantServiceProvider extends PackageServiceProvider
{
    public static string $name = 'assistant';

    public static string $viewNamespace = 'assistant';

    protected static bool $firstInstall = false;

    /**
     * Gives Ask DEKA to every existing role template, once, on the plugin's
     * first install (AQ3: every user). A re-install grants nothing, so a
     * removal on the Roles screen survives, as with every template extra.
     *
     * The permission rows are created here because the install command
     * generates Shield permissions only after endWith; Shield's later run
     * finds them and adds nothing.
     */
    public static function grantToRoleTemplates(): void
    {
        foreach ([AssistantAccess::USE_PERMISSION, AssistantAccess::SETTINGS_PERMISSION, 'page_assistant_usage'] as $name) {
            Permission::findOrCreate($name, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if (app()->bound(ForkPermissionRegistrar::class)) {
            app(ForkPermissionRegistrar::class)->forgetCachedPermissions();
        }

        foreach (array_keys(RoleTemplateProvisioner::EXTRA_PERMISSIONS) as $template) {
            app(RoleTemplateProvisioner::class)->addExtraPermissions($template);
        }
    }

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasViews()
            ->hasTranslations()
            ->hasConfigFile('assistant')
            ->hasMigrations([
                '2026_12_10_000001_create_assistant_tables',
                '2026_12_14_000001_create_assistant_saved_answers_table',
                '2026_12_14_000002_add_used_company_data_to_assistant_messages',
                '2026_12_14_000003_add_blocks_to_assistant_messages',
                '2026_12_19_000001_add_procedures_text_agreement_to_assistant_company_settings',
            ])
            ->runsMigrations()
            ->hasCommand(PruneConversations::class)
            ->hasCommand(EvaluateAnswers::class)
            ->hasInstallCommand(function (InstallCommand $command): void {
                $command
                    ->startWith(function (): void {
                        static::$firstInstall = ! Package::isPluginInstalled(static::$name);
                    })
                    ->runsMigrations()
                    ->endWith(function (): void {
                        if (static::$firstInstall) {
                            static::grantToRoleTemplates();
                        }
                    });
            })
            ->hasUninstallCommand(function (UninstallCommand $command): void {
                //
            })
            ->icon('assistant');
    }

    public function packageBooted(): void
    {
        // The top-bar button. Decided at render time, per request and per
        // company: registering it conditionally here would be decided once
        // for everyone (see the note on Plugin::register()).
        FilamentView::registerRenderHook(
            PanelsRenderHook::GLOBAL_SEARCH_AFTER,
            function (): string {
                if (! static::showsAssistant()) {
                    return '';
                }

                return Blade::render("@livewire('ask-deka')");
            },
        );

        // No floating button as well: a "Need help?" launcher at the bottom
        // right was tried on 2026-12-11 and removed the same day (user: "Ask
        // DEKA should be at the top right corner as it was"). Top bar only.
    }

    /**
     * Whether this request shows Deka AI: the admin panel, the plugin
     * installed, and AssistantAccess for the current company.
     */
    protected static function showsAssistant(): bool
    {
        return filament()->getCurrentPanel()?->getId() === 'admin'
            && Package::isPluginInstalled(static::$name)
            && AssistantAccess::mayUse(auth()->user(), AssistantAccess::currentCompanyId());
    }

    public function packageRegistered(): void
    {
        Livewire::component('ask-deka', AskDekaPanel::class);

        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(AssistantPlugin::make());
        });

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('assistant:prune')
                ->daily()
                ->withoutOverlapping()
                ->when(fn (): bool => Package::isPluginInstalled(static::$name));
        });
    }
}
