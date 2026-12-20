<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Systems365\PluginManager\Console\Commands\InstallCommand;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';

/**
 * A plugin's install skips dependencies that are already installed and
 * rebuilds the caches once. Installing every dependency again, each with its
 * own dependencies, ran a production deployment out of memory (Sentry
 * DEKAERP-2W, 2026-12-20).
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensureERPInstalled();

    InstallSpy::$permissions = [];
    InstallSpy::$caches = [];

    // top needs left and right; both need base.
    foreach (['base' => [], 'left' => ['zz-base'], 'right' => ['zz-base'], 'top' => ['zz-left', 'zz-right']] as $name => $needs) {
        installSpy("zz-{$name}", $needs);
    }
});

class InstallSpy extends InstallCommand
{
    public static array $permissions = [];

    public static array $caches = [];

    protected function regenerateAdminPanelPermissions(): void
    {
        static::$permissions[] = $this->package->name;
    }

    protected function refreshCaches(): void
    {
        static::$caches[] = $this->package->name;
    }
}

function installSpy(string $name, array $dependencies, array $migrations = []): void
{
    $package = (new Package)
        ->name($name)
        ->hasMigrations($migrations)
        ->hasDependencies($dependencies);

    // Any real plugin folder: updateOrCreate() reads its composer.json.
    $package->setBasePath(base_path('plugins/systems365/plugin-manager/src'));

    app(Kernel::class)->registerCommand((new InstallSpy($package))->installDependencies());
}

function markInstalled(string $name): void
{
    Plugin::query()->updateOrCreate(['name' => $name], ['author' => 'Test', 'is_installed' => true, 'is_active' => true]);
}

it('installs missing dependencies once each and rebuilds the caches once', function (): void {
    expect(Artisan::call('zz-top:install'))->toBe(0)
        ->and(InstallSpy::$permissions)->toBe(['zz-base', 'zz-left', 'zz-right', 'zz-top'])
        ->and(InstallSpy::$caches)->toBe(['zz-top'])
        ->and(Plugin::query()->where('name', 'like', 'zz-%')->where('is_installed', true)->count())->toBe(4);
});

it('does not install a dependency again when it is already installed', function (): void {
    markInstalled('zz-left');
    markInstalled('zz-right');

    Artisan::call('zz-top:install');

    expect(InstallSpy::$permissions)->toBe(['zz-top'])
        ->and(InstallSpy::$caches)->toBe(['zz-top'])
        ->and(Plugin::query()->firstWhere('name', 'zz-top')->dependencies()->count())->toBe(2);
});

it('still runs the plugin that was asked for, even when it is installed', function (): void {
    foreach (['zz-left', 'zz-right', 'zz-top'] as $name) {
        markInstalled($name);
    }

    Artisan::call('zz-top:install');

    expect(InstallSpy::$permissions)->toBe(['zz-top'])
        ->and(InstallSpy::$caches)->toBe(['zz-top']);
});

it('counts an installed dependency with a migration left to run as not ready', function (): void {
    $package = (new Package)->name('zz-behind')->hasMigrations(['zz_one', 'zz_two']);
    $command = new InstallSpy($package);

    expect($command->isAlreadyInstalled())->toBeFalse();

    markInstalled('zz-behind');
    DB::table('migrations')->insert(['migration' => 'zz_one', 'batch' => 1]);

    expect($command->isAlreadyInstalled())->toBeFalse();

    DB::table('migrations')->insert(['migration' => 'zz_two', 'batch' => 1]);

    expect($command->isAlreadyInstalled())->toBeTrue();
});
