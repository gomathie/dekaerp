<?php

use Illuminate\Support\Facades\DB;
use Webkul\Account\Console\Commands\CheckTaxDistributionLines;
use Webkul\Account\Enums\AmountType;
use Webkul\Account\Enums\DocumentType;
use Webkul\Account\Enums\RepartitionType;
use Webkul\Account\Models\TaxPartition;
use Webkul\PluginManager\Models\Plugin;
use Webkul\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');

    DB::table('plugins')->updateOrInsert(
        ['name' => 'accounts'],
        ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
    );

    Package::$plugins = Plugin::all()->keyBy('name');

    AccountHelper::actingAsAdmin();
});

function taxesWithoutLines(int $companyId): array
{
    $command = app(CheckTaxDistributionLines::class);
    $command->setLaravel(app());
    $command->setInput(new Symfony\Component\Console\Input\ArrayInput(
        ['--company' => $companyId],
        $command->getDefinition(),
    ));

    return $command->taxesWithoutLines()->keyBy('id')->all();
}

it('lists a tax that would book its amount to no account, and only that one', function () {
    $complete = AccountHelper::taxWithAccounts(15);
    $bare = AccountHelper::tax(15);
    $group = AccountHelper::groupTax([$complete]);

    $halfDone = AccountHelper::tax(5);
    TaxPartition::factory()->create([
        'tax_id'           => $halfDone->id,
        'document_type'    => DocumentType::INVOICE,
        'repartition_type' => RepartitionType::BASE,
        'factor_percent'   => 100,
        'company_id'       => $halfDone->company_id,
    ]);

    $found = taxesWithoutLines($complete->company_id);

    expect($found)->toHaveKey($bare->id)
        ->and($found[$bare->id]['missing'])->toBe(['invoice', 'refund'])
        ->and($found)->toHaveKey($halfDone->id)
        ->and($found[$halfDone->id]['missing'])->toBe(['refund'])
        ->and($found)->not->toHaveKey($complete->id)
        // A group tax carries no lines by design: its children post.
        ->and($found)->not->toHaveKey($group->id)
        ->and($group->amount_type)->toBe(AmountType::GROUP);
});

it('fails the command while such a tax exists', function () {
    $bare = AccountHelper::tax(15);

    $this->artisan('accounts:check-tax-lines', ['--company' => $bare->company_id])
        ->expectsOutputToContain('would book their amount to no account')
        ->assertExitCode(1);
});
