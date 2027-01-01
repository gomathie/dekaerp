<?php

use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Accounting\Filament\Clusters\Accounting\Resources\JournalEntryResource\Pages\EditJournalEntry;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../accounts/tests/Helpers/AccountHelper.php';

/**
 * UF-053d (upstream #1721): the account picker on journal entry lines showed
 * and searched names only, so typing a code such as 612000 found nothing. It
 * now labels and searches accounts by code and name, like invoice lines.
 */
beforeEach(function () {
    foreach (['accounts', 'accounting'] as $plugin) {
        TestBootstrapHelper::ensurePluginInstalled($plugin);

        DB::table('plugins')->updateOrInsert(
            ['name' => $plugin],
            ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
        );
    }

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');
});

it('shows journal line accounts with their code so they can be found by code', function () {
    AccountHelper::actingAsAdmin();

    $account = AccountHelper::account('expense');
    $account->forceFill(['code' => '612000', 'name' => 'Bank Fees UF053'])->save();
    $account->companies()->syncWithoutDetaching([AccountHelper::company()->id]);

    $entry = AccountHelper::journalEntry();
    AccountHelper::entryLine($entry, $account, 10, 0);

    $page = Livewire::test(EditJournalEntry::class, ['record' => $entry->id])->assertOk();

    $field = $page->instance()->form->getComponent(
        fn ($component): bool => $component instanceof Select && $component->getName() === 'account_id',
    );

    expect($field)->toBeInstanceOf(Select::class)
        ->and($field->getSearchResults('612000'))->toContain('612000 Bank Fees UF053');
});
