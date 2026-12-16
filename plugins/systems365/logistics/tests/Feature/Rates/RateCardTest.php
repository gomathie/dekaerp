<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Logistics\Enums\RateBasis;
use Systems365\Logistics\Exceptions\LogisticsNotEnabledException;
use Systems365\Logistics\Exceptions\NoRateFound;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateCardResource\Pages\ManageRateCards;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateZoneResource\Pages\ManageRateZones;
use Systems365\Logistics\Models\RateCard;
use Systems365\Logistics\Models\RateLine;
use Systems365\Logistics\Models\RateZone;
use Systems365\Logistics\Models\ServiceType;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Models\ShipmentLine;
use Systems365\Logistics\Services\RateCalculator;
use Systems365\Partner\Models\Partner;
use Systems365\Product\Models\Product;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Country;
use Systems365\Support\Models\Currency;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

beforeEach(function () {
    LogisticsHelper::install();
});

function rateFreightProduct(Company $company): Product
{
    return Product::withoutGlobalScopes()
        ->where('company_id', $company->id)
        ->where('reference', 'LOG-FREIGHT')
        ->firstOrFail();
}

/**
 * @param  array<int, array<string, mixed>>  $lines
 */
function rateCard(Company $company, array $lines, array $overrides = []): RateCard
{
    $card = RateCard::withoutGlobalScopes()->create(array_merge([
        'name'        => 'Standard road',
        'basis'       => RateBasis::WEIGHT,
        'product_id'  => rateFreightProduct($company)->id,
        'currency_id' => $company->currency_id,
        'company_id'  => $company->id,
    ], $overrides));

    foreach ($lines as $index => $line) {
        RateLine::withoutGlobalScopes()->create(array_merge(['rate_card_id' => $card->id, 'sort' => $index], $line));
    }

    return $card;
}

function ratedShipment(Company $company, float $weightKg, array $overrides = [], array $address = []): Shipment
{
    $customer = Partner::factory()->create(array_merge(['company_id' => $company->id], $address));

    $shipment = LogisticsHelper::shipment($company, array_merge(['customer_id' => $customer->id], $overrides));

    ShipmentLine::factory()->create(['shipment_id' => $shipment->id, 'weight_kg' => $weightKg, 'volume_m3' => 1, 'quantity' => 1]);

    return $shipment->refresh();
}

it('prices a shipment from the weight band of the narrowest matching zone', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $ghana = Country::query()->firstOrCreate(['code' => 'GH'], ['name' => 'Ghana']);

    $country = RateZone::withoutGlobalScopes()->create(['name' => 'Ghana', 'country_id' => $ghana->id, 'company_id' => $company->id]);
    $accra = RateZone::withoutGlobalScopes()->create(['name' => 'Accra', 'country_id' => $ghana->id, 'zip_prefixes' => 'GA, GT', 'company_id' => $company->id]);

    rateCard($company, [
        ['min_measure' => 0, 'max_measure' => 500, 'fixed_price' => 100, 'unit_price' => 1],
        ['rate_zone_id' => $country->id, 'min_measure' => 0, 'max_measure' => 500, 'fixed_price' => 50, 'unit_price' => 2],
        ['rate_zone_id' => $accra->id, 'min_measure' => 0, 'max_measure' => 500, 'fixed_price' => 20, 'unit_price' => 0.5],
        ['rate_zone_id' => $accra->id, 'min_measure' => 500, 'fixed_price' => 0, 'unit_price' => 0.4],
    ]);

    $inAccra = ratedShipment($company, 200, [], ['country_id' => $ghana->id, 'zip' => 'ga-145']);
    $inKumasi = ratedShipment($company, 200, [], ['country_id' => $ghana->id, 'zip' => 'AK-039']);
    $heavyInAccra = ratedShipment($company, 500, [], ['country_id' => $ghana->id, 'zip' => 'GA-145']);
    $abroad = ratedShipment($company, 200);

    $calculator = app(RateCalculator::class);

    expect($calculator->quote($inAccra)['price'])->toBe(120.0)
        ->and($calculator->quote($inKumasi)['price'])->toBe(450.0)
        // 500 kg is the start of the next band, never the end of the first.
        ->and($calculator->quote($heavyInAccra)['price'])->toBe(200.0)
        ->and($calculator->quote($abroad)['price'])->toBe(300.0)
        ->and($calculator->quote($abroad)['zone'])->toBeNull();
});

it('prefers the card of the shipment service type and skips expired and inactive cards', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $express = ServiceType::factory()->create(['company_id' => $company->id]);

    rateCard($company, [['fixed_price' => 10]], ['name' => 'Any service']);
    rateCard($company, [['fixed_price' => 99]], ['name' => 'Express', 'service_type_id' => $express->id]);
    rateCard($company, [['fixed_price' => 1]], ['name' => 'Old express', 'service_type_id' => $express->id, 'valid_until' => now()->subMonth()]);
    rateCard($company, [['fixed_price' => 2]], ['name' => 'Switched off', 'service_type_id' => $express->id, 'is_active' => false]);

    $calculator = app(RateCalculator::class);

    expect($calculator->quote(ratedShipment($company, 10, ['service_type_id' => $express->id]))['card']->name)->toBe('Express')
        ->and($calculator->quote(ratedShipment($company, 10))['card']->name)->toBe('Any service');
});

it('never prices with another company\'s rate card', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $other = LogisticsHelper::enable(LogisticsHelper::company());

    rateCard($other, [['fixed_price' => 10]], ['currency_id' => $company->currency_id]);

    expect(fn () => app(RateCalculator::class)->quote(ratedShipment($company, 10)))
        ->toThrow(NoRateFound::class, __('logistics::rates.errors.no-card'));
});

it('refuses a card in another currency rather than converting', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $otherCurrency = Currency::query()->whereKeyNot($company->currency_id)->firstOrFail();

    rateCard($company, [['fixed_price' => 10]], ['currency_id' => $otherCurrency->id]);

    expect(fn () => app(RateCalculator::class)->quote(ratedShipment($company, 10)))
        ->toThrow(NoRateFound::class, __('logistics::rates.errors.no-card-in-currency'));
});

it('refuses when no band covers the weight', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());

    rateCard($company, [['min_measure' => 0, 'max_measure' => 100, 'fixed_price' => 10]]);

    expect(fn () => app(RateCalculator::class)->quote(ratedShipment($company, 150)))
        ->toThrow(NoRateFound::class, __('logistics::rates.errors.no-line'));
});

it('charges nothing when the goods are worth at least the free-over threshold', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());

    rateCard($company, [['fixed_price' => 80]], ['free_over_amount' => 1000]);

    $calculator = app(RateCalculator::class);

    expect($calculator->quote(ratedShipment($company, 10, ['declared_value' => 1000])))->toMatchArray(['price' => 0.0, 'free' => true])
        ->and($calculator->quote(ratedShipment($company, 10, ['declared_value' => 999.99])))->toMatchArray(['price' => 80.0, 'free' => false]);
});

it('adds the rate card price as a charge that stays editable', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $shipment = ratedShipment($company, 120);

    rateCard($company, [['fixed_price' => 30, 'unit_price' => 2]], ['name' => 'Road']);

    FilamentHelper::actingAsCompanyUser($company, ['update_logistics_shipment']);

    $charge = app(RateCalculator::class)->priceShipment($shipment);

    expect((float) $charge->price_unit)->toBe(270.0)
        ->and($charge->product_id)->toBe(rateFreightProduct($company)->id)
        ->and($charge->company_id)->toBe($company->id)
        ->and($charge->move_line_id)->toBeNull()
        ->and($charge->description)->toContain('Road')->toContain('120 kg');

    $charge->update(['price_unit' => 250]);

    expect((float) $charge->refresh()->subtotal)->toBe(250.0);
});

it('refuses to add a rate card charge without the right to change the shipment', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $shipment = ratedShipment($company, 10);

    rateCard($company, [['fixed_price' => 30]]);

    FilamentHelper::actingAsCompanyUser($company, ['view_logistics_shipment']);

    expect(fn () => app(RateCalculator::class)->priceShipment($shipment))->toThrow(AuthorizationException::class)
        ->and($shipment->charges()->count())->toBe(0);
});

it('refuses to add a rate card charge once the company has switched Logistics off', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $shipment = ratedShipment($company, 10);

    rateCard($company, [['fixed_price' => 30]]);

    FilamentHelper::actingAsCompanyUser($company, ['update_logistics_shipment']);
    LogisticsHelper::disable($company);

    expect(fn () => app(RateCalculator::class)->priceShipment($shipment))->toThrow(LogisticsNotEnabledException::class);
});

it('generates the rate card and zone permissions', function () {
    FilamentHelper::bootAdminPanel();

    $permissions = collect(FilamentShield::getResources())
        ->flatMap(fn (array $resource): array => array_column($resource['permissions'] ?? [], 'key'))
        ->all();

    expect($permissions)->toContain('view_any_logistics_rate::card', 'create_logistics_rate::card', 'view_any_logistics_rate::zone');
});

it('opens the rate card and rate zone lists for users with permission', function (string $page, string $subject) {
    URL::resolveMissingNamedRoutesUsing(fn (): string => '#');

    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $card = rateCard($company, [['fixed_price' => 10]]);

    FilamentHelper::actingAsCompanyUser($company, ["view_any_logistics_{$subject}"]);

    $test = Livewire::test($page)->assertOk();

    if ($page === ManageRateCards::class) {
        $test->assertCanSeeTableRecords([$card]);
    }
})->with([
    'rate cards' => [ManageRateCards::class, 'rate::card'],
    'rate zones' => [ManageRateZones::class, 'rate::zone'],
]);
