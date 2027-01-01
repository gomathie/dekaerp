<?php

use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Systems365\PluginManager\Console\Commands\InstallInBackground;
use Systems365\PluginManager\Filament\Resources\PluginResource;
use Systems365\PluginManager\Filament\Resources\PluginResource\Pages\ListPlugins;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Services\PluginInstallRunner;
use Systems365\Security\Models\User;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/SecurityHelper.php';

beforeEach(function (): void {
    TestBootstrapHelper::ensureERPInstalled();
});

/**
 * Installs run outside the web request since 2026-11-12: the page starts
 * plugins:install-in-background and returns, because an in-request install
 * outlived the request and left the dialog open. The command marks the plugin
 * installed and notifies the user, or tells them why it failed, and refuses a
 * second install of the same plugin while one is running.
 */
function fakeInstallRunner(bool $ok, int $exitCode = 0, string $output = ''): void
{
    app()->instance(PluginInstallRunner::class, new class($ok, $exitCode, $output) extends PluginInstallRunner
    {
        public array $installed = [];

        public function __construct(private bool $ok, private int $exitCode, private string $output) {}

        public function install(string $plugin): array
        {
            $this->installed[] = $plugin;

            return ['ok' => $this->ok, 'exitCode' => $this->exitCode, 'output' => $this->output];
        }
    });
}

function backgroundTestPlugin(): Plugin
{
    return Plugin::query()->create([
        'name'         => 'zz-background-demo',
        'author'       => 'Test',
        'is_installed' => false,
        'is_active'    => false,
    ]);
}

it('marks the plugin installed and notifies the user who started it', function (): void {
    fakeInstallRunner(true);
    $plugin = backgroundTestPlugin();
    $user = User::factory()->create();

    $this->artisan('plugins:install-in-background', ['plugin' => $plugin->name, '--user' => $user->id])
        ->assertSuccessful();

    expect($plugin->refresh()->is_installed)->toBeTrue()
        ->and($plugin->is_active)->toBeTrue()
        ->and($user->notifications()->count())->toBe(1);
});

it('leaves the plugin uninstalled and tells the user why when the install fails', function (): void {
    fakeInstallRunner(false, 1, 'SQLSTATE broken');
    $plugin = backgroundTestPlugin();
    $user = User::factory()->create();

    $this->artisan('plugins:install-in-background', ['plugin' => $plugin->name, '--user' => $user->id])
        ->assertFailed();

    expect($plugin->refresh()->is_installed)->toBeFalse()
        ->and($user->notifications()->count())->toBe(1)
        ->and(json_encode($user->notifications()->first()->data))->toContain('SQLSTATE broken');
});

it('refuses a second install of the same plugin while one is running', function (): void {
    fakeInstallRunner(true);
    $plugin = backgroundTestPlugin();

    $lock = Cache::lock(InstallInBackground::lockKey($plugin->name), 60);
    $lock->get();

    try {
        $this->artisan('plugins:install-in-background', ['plugin' => $plugin->name])->assertFailed();

        expect($plugin->refresh()->is_installed)->toBeFalse();
    } finally {
        $lock->release();
    }
});

it('refuses an unknown plugin', function (): void {
    fakeInstallRunner(true);

    $this->artisan('plugins:install-in-background', ['plugin' => 'no-such-plugin'])->assertFailed();
});

/**
 * U8 (2026-12-01): plugins with their own per-company switch (Attendance,
 * Logistics) are off everywhere after install. The "installed" notice says
 * so for them, and only for them.
 */
it('tells the user to switch on a plugin that has its own per-company switch', function (): void {
    fakeInstallRunner(true);
    $plugin = backgroundTestPlugin();
    $user = User::factory()->create();
    $nextStep = __('plugin-manager::filament/resources/plugin.notifications.installed.switch-on', ['name' => $plugin->name]);

    expect(PluginInstallRunner::installedMessage($plugin->name))->not->toContain($nextStep);

    config(['plugin-manager.switched_on_per_company' => [$plugin->name]]);

    $this->artisan('plugins:install-in-background', ['plugin' => $plugin->name, '--user' => $user->id])
        ->assertSuccessful();

    expect(json_encode($user->notifications()->first()->data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
        ->toContain($nextStep);
});

/**
 * Changed on purpose, 2026-12-07 (user: customer messages merged into
 * Contacts, every company). This test used to expect customer-messages in
 * the list (2026-12-05: its own per-company switch, off by default). It is
 * no longer a module and has no switch, so it must not be named as a next
 * step after an install.
 *
 * Widened 2026-12-10 (Ask DEKA, plan 02): the assistant has its own
 * per-company switch, off by default, so it is named as a next step too.
 * Fleet the same day (F0, Fleet plan): its own switch, apart from Logistics.
 * Water factory 2026-12-14 (plan 11 WF-1): the grant is not the switch.
 */
it('lists the assistant, attendance, fleet, logistics and water factory, and no longer customer messages, as switched on per company', function (): void {
    expect(config('plugin-manager.switched_on_per_company'))->toBe(['assistant', 'attendances', 'fleet', 'logistics', 'water-factory']);
});

/**
 * 2026-12-20: two installs in production used up the instance's memory, so it
 * restarted and everyone got an error page while nothing was installed.
 */
it('refuses to start an install the server has no memory for', function (): void {
    $runner = fn (?int $free): PluginInstallRunner => new class($free) extends PluginInstallRunner
    {
        public array $started = [];

        public function __construct(private ?int $free) {}

        protected function freeMemoryMb(): ?int
        {
            return $this->free;
        }

        public function startInBackground(string $plugin, ?int $userId): void
        {
            $this->started[] = $plugin;
        }
    };

    expect($runner(null)->hasEnoughMemory())->toBeTrue()
        ->and($runner(PluginInstallRunner::MEMORY_MB)->hasEnoughMemory())->toBeTrue()
        ->and($runner(PluginInstallRunner::MEMORY_MB - 1)->hasEnoughMemory())->toBeFalse();

    FilamentHelper::bootAdminPanel();
    // Installing is the Super Admin's alone (UF-045b).
    $this->actingAs(User::query()->where('email', 'admin@example.com')->firstOrFail());
    $plugin = backgroundTestPlugin();

    foreach ([100 => [], 4000 => [$plugin->name]] as $free => $started) {
        app()->instance(PluginInstallRunner::class, $fake = $runner($free));

        Livewire::test(ListPlugins::class)
            ->set('activeTab', 'not_installed')
            ->callAction(TestAction::make('install')->table($plugin));

        expect($fake->started)->toBe($started);
    }
})->skip(PHP_OS_FAMILY === 'Windows', 'Windows installs inside the request.');

it('refuses install and uninstall to anyone but a Super Admin, even holding the plugins page', function (): void {
    FilamentHelper::bootAdminPanel();
    $admin = User::factory()->create();
    SecurityHelper::grantPermissions($admin, ['view_any_plugin_manager_plugin', 'update_plugin_manager_plugin', 'delete_plugin_manager_plugin']);
    $this->actingAs($admin->fresh());

    app()->instance(PluginInstallRunner::class, $fake = new class extends PluginInstallRunner
    {
        public array $started = [];

        public function startInBackground(string $plugin, ?int $userId): void
        {
            $this->started[] = $plugin;
        }
    });

    $plugin = backgroundTestPlugin();
    $installed = Plugin::query()->create([
        'name'         => 'zz-installed-demo',
        'author'       => 'Test',
        'is_installed' => true,
        'is_active'    => true,
    ]);

    Livewire::test(ListPlugins::class)
        ->set('activeTab', 'not_installed')
        ->assertActionHidden(TestAction::make('install')->table($plugin));

    Livewire::test(ListPlugins::class)
        ->set('activeTab', 'installed')
        ->assertActionHidden(TestAction::make('uninstall')->table($installed));

    expect($fake->started)->toBe([])
        ->and(PluginResource::mayInstallOrUninstall())->toBeFalse()
        ->and($installed->refresh()->is_installed)->toBeTrue();
});
