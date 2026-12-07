<?php

use Systems365\Sale\Models\Order;
use Systems365\Support\Enums\SequenceResetFrequency;
use Systems365\Support\Models\Sequence;
use Systems365\Support\Services\SequenceFormatUpgrade;

require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/SaleHelper.php';

/**
 * Owner decision, 2026-12-07: "INV-260411 where the 26 is the year", for
 * every document. Quotations and sales orders were SO-00012, with no year.
 * They are now SO-260012: the counter continues, and restarts each year.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('sales');
    SaleHelper::actingAsAdmin();
});

function salesOrderSequence(): Sequence
{
    return Sequence::withoutGlobalScopes()
        ->where('code', 'sales.order')
        ->whereNull('company_id')
        ->firstOrFail();
}

it('numbers a quotation SO, the two-digit year and a counter of four digits', function () {
    $first = SaleHelper::order();
    $second = SaleHelper::order();

    $pattern = '/^SO-'.now()->format('y').'(\d{4,})$/';

    expect($first->name)->toMatch($pattern)
        ->and($second->name)->toMatch($pattern)
        ->and((int) substr($second->name, 5))->toBe((int) substr($first->name, 5) + 1);
});

it('continues after an old SO-00012 number when existing sequences are moved over', function () {
    // The counter as every installation has it before the release.
    salesOrderSequence()->update([
        'prefix'          => 'SO-',
        'padding'         => 5,
        'reset_frequency' => SequenceResetFrequency::NEVER,
        'next_number'     => 12,
    ]);

    $old = SaleHelper::order();

    // As migrate does: nobody signed in.
    CompanyHelper::asNobody(fn () => app(SequenceFormatUpgrade::class)->run());

    $new = SaleHelper::order();

    expect($old->name)->toBe('SO-00012')
        ->and($new->name)->toBe('SO-'.now()->format('y').'0013')
        // The number already issued is not rewritten.
        ->and(Order::withoutGlobalScopes()->whereKey($old->id)->value('name'))->toBe('SO-00012');
});
