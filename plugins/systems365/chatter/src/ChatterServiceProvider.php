<?php

namespace Systems365\Chatter;

use Filament\Panel;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Livewire\Livewire;
use Systems365\Chatter\Livewire\ChatterPanel;
use Systems365\Chatter\Models\Attachment;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;
use Systems365\Support\Support\CompanyStorage;

class ChatterServiceProvider extends PackageServiceProvider
{
    public static string $name = 'chatter';

    public static string $viewNamespace = 'chatter';

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->isCore()
            ->hasViews()
            ->hasTranslations()
            ->hasRoutes(['web'])
            ->hasMigrations([
                '2024_12_11_101222_create_chatter_followers_table',
                '2024_12_23_062355_create_chatter_messages_table',
                '2024_12_23_080148_create_chatter_attachments_table',
                '2025_03_12_072356_add_column_is_read_to_chatter_messages_table',
                '2026_12_14_000001_add_acting_user_id_to_chatter_messages_table',
            ])
            ->runsMigrations();
    }

    public function packageBooted(): void
    {
        $this->registerCustomCss();

        Livewire::component('chatter-panel', ChatterPanel::class);

        // UF-049a: /secure-storage refuses stored chatter attachments; they
        // are served only by route chatter.attachment. Keyed, so a repeated
        // boot replaces the rule.
        CompanyStorage::serveOnlyThroughOwnRoute('chatter', fn (string $path): bool => Attachment::isStoredAttachmentPath($path));
    }

    public function packageRegistered(): void
    {
        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(ChatterPlugin::make());
        });
    }

    public function registerCustomCss()
    {
        FilamentAsset::register([
            Css::make('chatter', __DIR__.'/../resources/dist/chatter.css'),
        ], 'chatter');
    }
}
