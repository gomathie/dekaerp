<?php

use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Move;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Inventory\Enums\DeliveryStep;
use Systems365\Inventory\Enums\ReceptionStep;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Models\Warehouse;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Exceptions\StopLinkUnavailable;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Models\VanSaleLink;
use Systems365\Logistics\Services\VanSaleService;
use Systems365\Logistics\Services\VehicleStock;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

/**
 * Van sales from the truck (plan 13 WF-9). The token is stored as a hash.
 * The same client id does not create a second invoice. A foreign customer
 * is refused.
 */
beforeEach(function (): void {
    LogisticsHelper::install();
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    TestBootstrapHelper::ensurePluginInstalled('sales');
    PluginAccess::flush();
});

it('stores only a hash of the van-sale token and refuses another company customer', function (): void {
    $company = LogisticsHelper::enable(Company::query()->orderBy('id')->firstOrFail());
    $other = LogisticsHelper::enable(LogisticsHelper::company());

    // Create the other company's customer before this company's user is
    // signed in. BelongsToCompany refuses a write the actor does not belong to.
    $foreign = Partner::factory()->create(['company_id' => $other->id]);

    FilamentHelper::actingAsCompanyUser($company, ['dispatch_logistics_trip']);

    $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'is_active' => true]);
    $trip = Trip::query()->create([
        'company_id' => $company->id,
        'state'      => TripState::PLANNED,
        'vehicle_id' => $vehicle->id,
    ]);

    $token = app(VanSaleService::class)->issue($trip);
    $link = VanSaleLink::withoutGlobalScopes()->where('trip_id', $trip->id)->first();

    expect($link->token_hash)->toBe(hash('sha256', $token))
        ->and($link->token_hash)->not->toBe($token);

    $product = Product::factory()->create(['company_id' => $company->id, 'is_storable' => true]);

    expect(fn () => app(VanSaleService::class)->sell($link, $foreign->id, [
        ['product_id' => $product->id, 'quantity' => 1],
    ], 'sale-1'))->toThrow(ValidationException::class, __('logistics::loading.errors.other-company'));
});

it('replays a van sale with the same client id', function (): void {
    $company = LogisticsHelper::enable(Company::query()->orderBy('id')->firstOrFail());
    FilamentHelper::actingAsCompanyUser($company, ['dispatch_logistics_trip']);

    $warehouse = Warehouse::factory()->create(['company_id' => $company->id, 'sort' => 1]);
    $warehouse->update([
        'reception_steps' => ReceptionStep::ONE_STEP,
        'delivery_steps'  => DeliveryStep::ONE_STEP,
        'sort'            => 2,
    ]);
    $warehouse->refresh();

    $product = Product::factory()->create([
        'is_storable' => true,
        'company_id'  => $company->id,
        'price'       => 5,
    ]);
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'is_active' => true]);
    $truck = app(VehicleStock::class)->locationFor($vehicle, $warehouse);
    ProductQuantity::query()->create([
        'product_id'        => $product->id,
        'location_id'       => $truck->id,
        'quantity'          => 10,
        'reserved_quantity' => 0,
        'incoming_at'       => now(),
        'company_id'        => $company->id,
    ]);

    $trip = Trip::query()->create([
        'company_id' => $company->id,
        'state'      => TripState::PLANNED,
        'vehicle_id' => $vehicle->id,
    ]);
    $token = app(VanSaleService::class)->issue($trip);
    $link = app(VanSaleService::class)->resolve($token);
    $customer = Partner::factory()->create(['company_id' => $company->id]);

    $first = app(VanSaleService::class)->sell($link, $customer->id, [
        ['product_id' => $product->id, 'quantity' => 2],
    ], 'sale-replay');
    $second = app(VanSaleService::class)->sell($link, $customer->id, [
        ['product_id' => $product->id, 'quantity' => 2],
    ], 'sale-replay');

    expect($second['invoice_id'])->toBe($first['invoice_id']);
});

it('shows the replay notice on the van-sale page', function (): void {
    $company = LogisticsHelper::enable(Company::query()->orderBy('id')->firstOrFail());
    FilamentHelper::actingAsCompanyUser($company, ['dispatch_logistics_trip']);

    $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'is_active' => true]);
    $trip = Trip::query()->create([
        'company_id' => $company->id,
        'state'      => TripState::PLANNED,
        'vehicle_id' => $vehicle->id,
    ]);
    $token = app(VanSaleService::class)->issue($trip);

    // The web guard by name: the default guard can be Sanctum's, which has no
    // logout().
    auth()->guard('web')->logout();

    $this->get(route('logistics.van-sale.show', ['token' => $token]))
        ->assertOk()
        ->assertSee(__('logistics::van-sale.replay-notice'));
});

/**
 * A company user who may dispatch, a one-step warehouse, a truck holding 10
 * of a product, and a van-sale link for a trip with that truck.
 *
 * @return array{link: VanSaleLink, product: Product, customer: Partner, company: Company}
 */
function vanSaleSetup(): array
{
    $company = LogisticsHelper::enable(Company::query()->orderBy('id')->firstOrFail());
    FilamentHelper::actingAsCompanyUser($company, ['dispatch_logistics_trip']);

    $warehouse = Warehouse::factory()->create(['company_id' => $company->id, 'sort' => 1]);
    $warehouse->update([
        'reception_steps' => ReceptionStep::ONE_STEP,
        'delivery_steps'  => DeliveryStep::ONE_STEP,
        'sort'            => 2,
    ]);

    $product = Product::factory()->create(['is_storable' => true, 'company_id' => $company->id, 'price' => 5]);
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'is_active' => true]);
    $truck = app(VehicleStock::class)->locationFor($vehicle, $warehouse->refresh());
    ProductQuantity::query()->create([
        'product_id'        => $product->id,
        'location_id'       => $truck->id,
        'quantity'          => 10,
        'reserved_quantity' => 0,
        'incoming_at'       => now(),
        'company_id'        => $company->id,
    ]);

    $trip = Trip::query()->create([
        'company_id' => $company->id,
        'state'      => TripState::PLANNED,
        'vehicle_id' => $vehicle->id,
    ]);
    $link = app(VanSaleService::class)->resolve(app(VanSaleService::class)->issue($trip));

    return [
        'link'     => $link,
        'product'  => $product,
        'customer' => Partner::factory()->create(['company_id' => $company->id]),
        'company'  => $company,
    ];
}

it('refuses a van sale once the issuer can no longer dispatch, with the same 404 as an unknown link', function (): void {
    // Review 2026-12-16: the sale ran as whoever was signed in, and a
    // deactivated dispatcher's link kept posting invoices.
    ['link' => $link, 'product' => $product, 'customer' => $customer] = vanSaleSetup();

    User::query()->whereKey($link->created_by_id)->update(['is_active' => false]);
    auth()->guard('web')->logout();

    expect(fn () => app(VanSaleService::class)->sell($link, $customer->id, [
        ['product_id' => $product->id, 'quantity' => 1],
    ], 'sale-inactive'))->toThrow(StopLinkUnavailable::class);
});

it('refuses to sell more than the truck holds and makes no invoice', function (): void {
    // Review 2026-12-16: the invoice billed the full quantity while the
    // delivery shipped only what the truck could reserve.
    ['link' => $link, 'product' => $product, 'customer' => $customer, 'company' => $company] = vanSaleSetup();

    $invoices = fn (): int => Move::withoutGlobalScopes()
        ->where('company_id', $company->id)
        ->where('move_type', MoveType::OUT_INVOICE)
        ->count();
    $before = $invoices();

    expect(fn () => app(VanSaleService::class)->sell($link, $customer->id, [
        ['product_id' => $product->id, 'quantity' => 15],
    ], 'sale-too-many'))->toThrow(ValidationException::class, __('logistics::loading.errors.not-on-truck'));

    expect($invoices())->toBe($before);
});
