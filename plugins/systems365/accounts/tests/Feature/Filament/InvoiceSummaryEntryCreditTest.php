<?php

use Systems365\Account\Enums\MoveType;
use Systems365\Account\Livewire\InvoiceSummary;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';

/**
 * UF-050f (upstream #1869): an outstanding credit that comes from a manual
 * journal entry has no payment; its link was built as a payment link with an
 * empty id and the invoice page failed.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');
});

it('lists a credit from a journal entry without a payment link instead of failing', function () {
    $summary = new InvoiceSummary;

    expect($summary->getResourceUrl([
        'move_type'          => MoveType::ENTRY,
        'move_id'            => 1,
        'account_payment_id' => null,
    ]))->toBeNull();
});
