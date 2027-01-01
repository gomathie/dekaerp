<?php

use App\Support\Demo\DemoPopulator;
use App\Support\Demo\DemoStock;
use App\Support\Demo\Profiles\AbstractDemoProfile;
use App\Support\Demo\Profiles\TechProfile;
use App\Support\Demo\Profiles\WaterProfile;
use Illuminate\Support\Facades\Auth;
use Systems365\Account\Enums\AccountType;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\Move;
use Systems365\CustomerMessage\Models\Message;
use Systems365\Employee\Models\Employee;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Enums\ProductTracking;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\OrderPoint;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\Warehouse;
use Systems365\Inventory\Services\StockValuation;
use Systems365\Partner\Models\Partner;
use Systems365\Procedure\Models\Procedure;
use Systems365\Product\Models\Category;
use Systems365\Product\Models\CustomerPriceList;
use Systems365\Product\Models\PriceList;
use Systems365\Purchase\Models\LandedCost;
use Systems365\Purchase\Models\Order as PurchaseOrder;
use Systems365\Sale\Models\Order as SaleOrder;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Currency;

require_once __DIR__.'/Helpers.php';

/**
 * Plan 06 D1, VOLTA TECH HUB LTD: demo:populate --profile=tech fills its own
 * company through the services, once, never another company, with its own
 * login. Run with the tech sections that are new or read tech data; the
 * shared sales and purchases sections are covered by DemoPopulateTest.
 */
beforeEach(function (): void {
    demoSetUp(['accounting']);
});

const DEMO_TECH_SECTIONS = ['user', 'accounting', 'contacts', 'products', 'pricelists', 'imports', 'retail', 'stock', 'hr', 'procedures', 'timeoff', 'messages'];

function techCompany()
{
    // A cedi-like company currency: anything but the import currency.
    $currency = Currency::query()->where('name', '!=', 'USD')->orderBy('id')->firstOrFail();

    return CompanyHelper::company(['name' => 'Volta Tech Hub Ltd', 'currency_id' => $currency->id]);
}

/** As a Super Admin does on Inventory settings, before the imports run. */
function techPerpetual(int $companyId): void
{
    $account = fn (array $where) => Account::withoutGlobalScopes()->where('deprecated', false)->where(owned_by_company($companyId))->where($where)->orderBy('code')->value('id');

    // The owner switches from the screen while signed in; the opening entry
    // takes its creator from the signed-in user, so the test signs one in.
    Auth::shouldUse('web');
    Auth::guard('web')->setUser(
        User::query()->where('email', 'like', 'demo.volta@%')->firstOrFail()
    );

    app(StockValuation::class)->switchToPerpetual(
        $companyId,
        $account(['name' => 'Stock Valuation']),
        $account(['name' => 'Stock Interim (Received)']),
        $account(['account_type' => AccountType::EXPENSE_DIRECT_COST]),
        $account(['account_type' => AccountType::EQUITY_UNAFFECTED]),
    );

    Auth::guard('web')->forgetUser();
}

/** @return array<string, int> */
function techCounts(int $companyId): array
{
    return [
        'contacts'    => Partner::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'products'    => Product::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'lots'        => Lot::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'price_lists' => PriceList::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'purchases'   => PurchaseOrder::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'landed'      => LandedCost::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'sales'       => SaleOrder::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'moves'       => Move::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'operations'  => Operation::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'reorder'     => OrderPoint::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'warehouses'  => Warehouse::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'employees'   => Employee::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'procedures'  => Procedure::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'messages'    => Message::withoutGlobalScopes()->where('company_id', $companyId)->count(),
    ];
}

it('fills the tech shop through the services, then adds nothing on a second run', function (): void {
    $other = CompanyHelper::company();
    $company = techCompany();
    $otherBefore = techCounts($other->id);
    $populator = app(DemoPopulator::class);
    $profile = new TechProfile;

    // Imports wait for perpetual valuation; everything else goes ahead.
    $report = $populator->run($company, null, ['user', 'accounting', 'contacts', 'products'], $profile);
    expect(collect($report)->where('status', 'failed')->all())->toBe([]);
    expect($populator->run($company, null, ['imports'], $profile)['imports']['status'])->toBe('skipped');

    techPerpetual($company->id);

    $report = $populator->run($company, null, DEMO_TECH_SECTIONS, $profile);

    foreach (['pricelists', 'imports', 'retail', 'stock', 'procedures', 'messages'] as $section) {
        expect($report[$section]['status'])->toBe('done', $section.': '.$report[$section]['message']);
    }

    expect(collect($report)->where('status', 'failed')->all())->toBe([]);

    $first = techCounts($company->id);
    $products = collect($profile->products());
    $serials = $products->filter(fn (array $row): bool => ($row[7] ?? null) === 'serial');

    expect($first['products'])->toBe(40)
        ->and($first['lots'])->toBe((int) $serials->sum(fn (array $row): float => $row[4]))
        ->and(Product::withoutGlobalScopes()->where('company_id', $company->id)->where('tracking', ProductTracking::SERIAL)->count())->toBe($serials->count())
        ->and(Product::withoutGlobalScopes()->where('company_id', $company->id)->whereNotNull('barcode')->count())->toBe($products->filter(fn (array $row): bool => isset($row[6]))->count())
        ->and(Category::withoutGlobalScopes()->where('company_id', $company->id)->where('name', 'Smartphones')->first()?->parent?->name)->toBe('Phones')
        ->and($first['price_lists'])->toBe(2)
        ->and(CustomerPriceList::query()->whereIn('price_list_id', PriceList::withoutGlobalScopes()->where('company_id', $company->id)->pluck('id'))->count())->toBe(6)
        ->and(PurchaseOrder::withoutGlobalScopes()->where('company_id', $company->id)->where('origin', 'like', 'DEMO-IMP%')->where('currency_id', Currency::query()->where('name', 'USD')->value('id'))->count())->toBe(2)
        ->and($first['landed'])->toBe(2)
        ->and(SaleOrder::withoutGlobalScopes()->where('company_id', $company->id)->where('client_order_ref', 'like', 'DEMO-W%')->count())->toBe(11)
        ->and(Move::withoutGlobalScopes()->where('company_id', $company->id)->where('move_type', 'out_refund')->where('state', 'posted')->count())->toBe(1)
        ->and($first['reorder'])->toBe(4)
        ->and($first['warehouses'])->toBe(2)
        ->and(Operation::withoutGlobalScopes()->where('company_id', $company->id)->where('origin', DemoStock::TRANSFER_ORIGIN)->value('state'))->toBe(OperationState::DONE)
        ->and($first['employees'])->toBe(8)
        ->and(Procedure::withoutGlobalScopes()->where('company_id', $company->id)->where('title', 'How to book a phone repair')->exists())->toBeTrue()
        ->and($first['messages'])->toBe(1);

    // Walk-in sales are paid at once.
    $walkIn = SaleOrder::withoutGlobalScopes()->where('company_id', $company->id)->where('client_order_ref', 'like', 'DEMO-W0%')->get();
    expect($walkIn->flatMap(fn ($order) => $order->accountMoves()->withoutGlobalScopes()->get())->pluck('payment_state')->map(fn ($state) => $state?->value ?? $state)->unique()->values()->all())->toBe(['paid']);

    $second = $populator->run($company, null, DEMO_TECH_SECTIONS, $profile);

    expect(collect($second)->where('status', 'failed')->all())->toBe([])
        ->and(techCounts($company->id))->toBe($first)
        ->and(techCounts($other->id))->toBe($otherBefore);
});

it('gives each profile its own login and never reuses another company\'s', function (): void {
    $water = CompanyHelper::company();
    $tech = techCompany();
    $populator = app(DemoPopulator::class);

    $populator->run($water, null, ['user'], new WaterProfile);
    $populator->run($tech, null, ['user'], new TechProfile);

    expect(User::query()->where('email', 'demo.volta@demo-test.example.com')->first()?->allowedCompanies()->pluck('companies.id')->all())->toBe([$tech->id])
        ->and(User::query()->where('email', 'demo@demo-test.example.com')->first()?->allowedCompanies()->pluck('companies.id')->all())->toBe([$water->id]);

    // The water login already belongs to another company: refused, and no
    // section writes into the tech company as that login.
    $report = $populator->run($tech, null, ['user', 'contacts'], new WaterProfile);

    expect($report['user']['status'])->toBe('failed')
        ->and($report['contacts']['status'])->toBe('skipped')
        ->and(Partner::withoutGlobalScopes()->where('company_id', $tech->id)->where('name', WaterProfile::CUSTOMERS[0][0])->exists())->toBeFalse();
});

it('refuses an unknown profile', function (): void {
    AbstractDemoProfile::for('bakery');
})->throws(InvalidArgumentException::class);
