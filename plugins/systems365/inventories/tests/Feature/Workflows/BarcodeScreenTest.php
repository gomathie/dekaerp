<?php

use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\HtmlString;
use Livewire\Livewire;
use Systems365\Barcode\Livewire\Dashboard;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';

/**
 * 2026-12-31 (owner: DEKA does not use nativephp/mobile): the barcode screen
 * is a plain web page. Its layout printed `Native\Mobile\Edge\Edge::all()`
 * and its routes ran nativephp-remote's RenderHostedNativeUi, which calls
 * the same class; with the package removed either one fatals the page.
 */
beforeEach(function () {
    foreach (['products', 'inventories'] as $plugin) {
        TestBootstrapHelper::ensurePluginInstalled($plugin);

        DB::table('plugins')->updateOrInsert(
            ['name' => $plugin],
            ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
        );
    }

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');
});

it('renders the barcode dashboard as a plain web page with its own header', function () {
    FilamentHelper::actingAs(['view_any_inventory_receipt']);

    Livewire::test(Dashboard::class)
        ->assertOk()
        ->assertSee(__('barcode::app.title'));
});

it('renders the barcode layout without any native app payload', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $html = view('barcode::layouts.app', ['slot' => new HtmlString('<p>barcode body</p>')])->render();

    expect($html)->toContain('barcode body')
        ->not->toContain('barcode-native-ui');
});

it('keeps the barcode routes free of nativephp middleware', function () {
    $routes = file_get_contents(base_path('plugins/systems365/barcode/routes/web.php'));

    expect($routes)->not->toContain('NativephpRemote')
        ->not->toContain('RenderHostedNativeUi');
});
