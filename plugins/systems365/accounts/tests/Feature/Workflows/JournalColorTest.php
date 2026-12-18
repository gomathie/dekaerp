<?php

use Illuminate\Support\Facades\DB;
use Systems365\Account\Models\Journal;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * UF-044n (upstream #1865): journals seeded with the colours "11" and "0"
 * could not be saved from the edit form, whose colour picker accepts only
 * #rrggbb. The seeder and factory now write a hex colour or none, and a
 * migration clears every stored colour that is not #rrggbb.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');

    DB::table('plugins')->updateOrInsert(
        ['name' => 'accounts'],
        ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
    );

    Package::$plugins = Plugin::all()->keyBy('name');

    AccountHelper::actingAsAdmin();
});

it('clears journal colours that are not #rrggbb and keeps valid ones', function () {
    $journals = Journal::withoutGlobalScopes()->orderBy('id')->limit(4)->get();

    expect($journals)->toHaveCount(4);

    $colours = ['11', '0', '#1a2B3c', null];

    foreach ($journals->values() as $index => $journal) {
        DB::table('accounts_journals')->where('id', $journal->id)->update(['color' => $colours[$index]]);
    }

    $migration = require __DIR__.'/../../../database/migrations/2026_12_17_000001_clear_invalid_journal_colors.php';
    $migration->up();

    $stored = DB::table('accounts_journals')->whereIn('id', $journals->modelKeys())->orderBy('id')->pluck('color')->all();

    expect($stored)->toBe([null, null, '#1a2B3c', null]);

    expect(DB::table('accounts_journals')->whereNotNull('color')->pluck('color')->all())
        ->each->toMatch('/^#[0-9A-Fa-f]{6}$/');
});

it('makes factory journals with a colour the edit form accepts', function () {
    expect(Journal::factory()->make()->color)->toMatch('/^#[0-9A-Fa-f]{6}$/');
});
