<?php

use Systems365\Purchase\Enums\RequisitionType;
use Systems365\Purchase\Models\Requisition;
use Systems365\Support\Enums\SequenceResetFrequency;
use Systems365\Support\Models\Sequence;
use Systems365\Support\Services\SequenceFormatUpgrade;

require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/PurchaseHelper.php';

/**
 * Owner decision, 2026-12-07: "INV-260411 where the 26 is the year", for
 * every document. Purchase orders were PO-00012 and purchase agreements
 * "BO/" and the database id; both are now letters, year and counter.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('purchases');
    PurchaseHelper::actingAsAdmin();
});

it('continues after an old PO-00012 number when existing sequences are moved over', function () {
    // The counter as every installation has it before the release.
    Sequence::withoutGlobalScopes()
        ->where('code', 'purchases.order')
        ->whereNull('company_id')
        ->firstOrFail()
        ->update([
            'prefix'          => 'PO-',
            'padding'         => 5,
            'reset_frequency' => SequenceResetFrequency::NEVER,
            'next_number'     => 12,
        ]);

    // The factory fills a name, and a named order is never numbered.
    $old = PurchaseHelper::order(['name' => null]);

    // As migrate does: nobody signed in.
    CompanyHelper::asNobody(fn () => app(SequenceFormatUpgrade::class)->run());

    $new = PurchaseHelper::order(['name' => null]);
    $next = PurchaseHelper::order(['name' => null]);

    expect($old->name)->toBe('PO-00012')
        ->and($new->name)->toBe('PO-'.now()->format('y').'0013')
        ->and($next->name)->toBe('PO-'.now()->format('y').'0014');
});

it('numbers a purchase agreement once, from its company\'s own counter', function () {
    $company = PurchaseHelper::company();
    $year = now()->format('y');

    $blanket = Requisition::factory()->create(['type' => RequisitionType::BLANKET_ORDER, 'company_id' => $company->id]);
    $second = Requisition::factory()->create(['type' => RequisitionType::BLANKET_ORDER, 'company_id' => $company->id]);
    $template = Requisition::factory()->create(['type' => RequisitionType::PURCHASE_TEMPLATE, 'company_id' => $company->id]);

    expect($blanket->name)->toBe("BO-{$year}0001")
        ->and($second->name)->toBe("BO-{$year}0002")
        ->and($template->name)->toBe("PT-{$year}0001")
        ->and(Sequence::withoutGlobalScopes()->where('code', Requisition::BLANKET_ORDER_SEQUENCE)->pluck('company_id')->all())
        ->toBe([$company->id]);

    // A number already issued stays, whatever is saved afterwards.
    $blanket->update(['type' => RequisitionType::PURCHASE_TEMPLATE, 'reference' => 'Changed']);

    expect($blanket->refresh()->name)->toBe("BO-{$year}0001");
});
