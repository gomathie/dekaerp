<?php

namespace Systems365\PluginManager\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use ReflectionClass;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;
use Systems365\Support\Models\Company;

class Plugin extends Model implements Sortable
{
    use SortableTrait;

    protected $fillable = [
        'name',
        'author',
        'summary',
        'description',
        'latest_version',
        'license',
        'is_active',
        'is_installed',
        'sort',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public $sortable = [
        'order_column_name'  => 'sort',
        'sort_when_creating' => true,
    ];

    /**
     * The companies allowed to use this plugin.
     *
     * Read without AllowedCompanyScope on purpose: this is the grant list
     * itself, so scoping it to the acting user's companies would make the
     * answer depend on who is asking.
     */
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_plugin', 'plugin_id', 'company_id')
            ->withoutGlobalScopes()
            ->withTimestamps();
    }

    /**
     * The version shown on the Plugins page.
     *
     * Read from the plugin's own composer.json on every view (user,
     * 2026-11-13: a plugin we improved must not show upstream's number).
     * The stored `latest_version` only changes on install or sync, so
     * reading the file means a release needs no deploy step to show its
     * number. Each plugin has its own version (user, 2026-11-13): a release
     * that adds a feature to a plugin bumps its minor, fixes only its patch.
     */
    public function currentVersion(): string
    {
        $path = base_path('plugins/systems365/'.basename($this->name).'/composer.json');

        $version = is_file($path)
            ? data_get(json_decode((string) file_get_contents($path), true), 'version')
            : null;

        return is_string($version) && $version !== ''
            ? $version
            : ($this->latest_version ?: '1.0.0');
    }

    public function dependencies(): BelongsToMany
    {
        return $this->belongsToMany(
            Plugin::class,
            'plugin_dependencies',
            'plugin_id',
            'dependency_id'
        );
    }

    public function dependents(): BelongsToMany
    {
        return $this->belongsToMany(
            Plugin::class,
            'plugin_dependencies',
            'dependency_id',
            'plugin_id'
        );
    }

    protected static function getAllPluginPackages(): array
    {
        $packages = [];

        $panels = app('filament')->getPanels();

        foreach ($panels as $panel) {
            foreach ($panel->getPlugins() as $pluginId => $plugin) {
                $pluginClass = get_class($plugin);

                $serviceProviderClass = str_replace('Plugin', 'ServiceProvider', $pluginClass);

                if (! class_exists($serviceProviderClass)) {
                    continue;
                }

                $reflection = new ReflectionClass($serviceProviderClass);

                if (! $reflection->isSubclassOf(PackageServiceProvider::class)) {
                    continue;
                }

                $serviceProvider = new $serviceProviderClass(app());

                $package = new Package;

                $serviceProvider->configureCustomPackage($package);

                if ($package->isCore) {
                    continue;
                }

                $package->basePath = dirname($reflection->getFileName(), 2);

                $packages[$pluginId] = $package;
            }
        }

        return $packages;
    }

    public function getPackageAttribute(): ?Package
    {
        $packages = static::getAllPluginPackages();

        return $packages[$this->name] ?? null;
    }

    public function getDependenciesFromConfig(): array
    {
        return $this->package?->dependencies ?? [];
    }

    public function getDependentsFromConfig(): array
    {
        $packages = static::getAllPluginPackages();

        $dependents = [];

        foreach ($packages as $pluginName => $package) {
            if ($pluginName === $this->name) {
                continue;
            }

            if (! in_array($this->name, $package->dependencies)) {
                continue;
            }

            $dependents[] = $pluginName;
        }

        return $dependents;
    }
}
