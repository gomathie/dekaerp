<?php

namespace Systems365\Field;

use Filament\Panel;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\Facades\Gate;
use Systems365\Field\Models\Field;
use Systems365\Field\Policies\FieldPolicy;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;

class FieldServiceProvider extends PackageServiceProvider
{
    public static string $name = 'fields';

    public static string $viewNamespace = 'fields';

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->isCore()
            ->hasViews()
            ->hasTranslations()
            ->hasMigrations([
                '2024_11_13_052541_create_custom_fields_table',
            ])
            ->runsMigrations();
    }

    public function packageBooted(): void
    {
        $this->registerCustomCss();

        Gate::policy(Field::class, FieldPolicy::class);
    }

    public function packageRegistered(): void
    {
        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(FieldsPlugin::make());
        });
    }

    public function registerCustomCss()
    {
        FilamentAsset::register([
            Css::make('fields', __DIR__.'/../resources/dist/fields.css'),
        ], 'fields');
    }
}
