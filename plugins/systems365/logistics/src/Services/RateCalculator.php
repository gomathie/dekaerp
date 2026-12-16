<?php

namespace Systems365\Logistics\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Systems365\Logistics\Enums\RateBasis;
use Systems365\Logistics\Exceptions\NoRateFound;
use Systems365\Logistics\Models\RateCard;
use Systems365\Logistics\Models\RateLine;
use Systems365\Logistics\Models\RateZone;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Models\ShipmentCharge;
use Systems365\Logistics\Models\ShipmentLine;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\Partner\Models\Partner;
use Systems365\Product\Models\Product;
use Systems365\Support\Models\Company;

/**
 * Prices a shipment from its company's rate cards (WP-19, D19, O6). The one
 * rule for which card, zone and band apply; the charges screen only calls it.
 *
 * Rate cards price Logistics charges only. A sales quotation keeps its price
 * from Products' PriceResolver (D1); nothing here is read by Sales.
 *
 * Everything is read past the global scopes and filtered by the shipment's
 * company: pricing follows the record, never the session, so a dispatcher
 * working in another company can neither use nor see its cards.
 */
class RateCalculator
{
    /**
     * @return array{card: RateCard, line: RateLine, zone: ?RateZone, measure: float, price: float, free: bool}
     */
    public function quote(Shipment $shipment): array
    {
        $companyId = (int) $shipment->company_id;
        $currencyId = (int) ($shipment->currency_id ?: Company::query()->whereKey($companyId)->value('currency_id'));
        $on = ($shipment->planned_pickup_at ?? now())->toDateString();

        $cards = $this->cardsFor($companyId, $shipment->service_type_id, $on);

        if ($cards->isEmpty()) {
            throw NoRateFound::because('no-card');
        }

        $cards = $cards->where('currency_id', $currencyId);

        if ($cards->isEmpty()) {
            throw NoRateFound::because('no-card-in-currency');
        }

        [$countryId, $stateId, $zip] = $this->destination($shipment);

        $zones = RateZone::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->get()
            ->keyBy('id');

        foreach ($cards as $card) {
            $measure = $this->measure($shipment, $card->basis);

            $match = RateLine::withoutGlobalScopes()
                ->where('rate_card_id', $card->id)
                ->orderBy('sort')
                ->orderBy('id')
                ->get()
                ->filter(fn (RateLine $line): bool => $line->coversMeasure($measure))
                ->map(function (RateLine $line) use ($zones, $countryId, $stateId, $zip): ?array {
                    if ($line->rate_zone_id === null) {
                        return ['line' => $line, 'zone' => null, 'rank' => -1];
                    }

                    $zone = $zones->get($line->rate_zone_id);

                    return $zone?->matches($countryId, $stateId, $zip)
                        ? ['line' => $line, 'zone' => $zone, 'rank' => $zone->specificity()]
                        : null;
                })
                ->filter()
                // The narrowest zone wins; a line with no zone is the fallback.
                ->sortByDesc('rank')
                ->first();

            if ($match === null) {
                continue;
            }

            // O6 free-over threshold: goods worth at least this travel free.
            $free = $card->free_over_amount !== null
                && $shipment->declared_value !== null
                && (float) $shipment->declared_value >= (float) $card->free_over_amount;

            return [
                'card'    => $card,
                'line'    => $match['line'],
                'zone'    => $match['zone'],
                'measure' => $measure,
                'price'   => $free ? 0.0 : $match['line']->priceFor($measure),
                'free'    => $free,
            ];
        }

        throw NoRateFound::because('no-line');
    }

    /**
     * Add the quoted price to the shipment as a charge. It is an ordinary
     * charge afterwards: the dispatcher may still edit or delete it.
     */
    public function priceShipment(Shipment $shipment): ShipmentCharge
    {
        // Repeated here: the Super Admin Gate::before skips the policy, and
        // the switch is per company (the same pair the charges screen asks).
        LogisticsAccess::ensureEnabled((int) $shipment->company_id);
        Gate::authorize('update', $shipment);

        $quote = $this->quote($shipment);
        $card = $quote['card'];

        // A card's product is chosen from its own company's products, but a
        // product can move or be deleted since: refuse rather than bill
        // another company's product or a line with no account.
        $product = $card->product_id
            ? Product::withoutGlobalScopes()
                ->whereKey($card->product_id)
                ->where(fn ($query) => $query->where('company_id', $shipment->company_id)->orWhereNull('company_id'))
                ->whereNull('deleted_at')
                ->first()
            : null;

        if ($product === null) {
            throw NoRateFound::because('no-product', ['card' => $card->name]);
        }

        $measure = $card->basis === RateBasis::FLAT
            ? ''
            : ' · '.rtrim(rtrim(number_format($quote['measure'], 3, '.', ''), '0'), '.').' '.$card->basis->unit();

        return DB::transaction(fn (): ShipmentCharge => ShipmentCharge::query()->create([
            'shipment_id' => $shipment->id,
            'product_id'  => $product->id,
            'uom_id'      => $product->uom_id,
            'currency_id' => $card->currency_id,
            'description' => __($quote['free'] ? 'logistics::rates.charge.description-free' : 'logistics::rates.charge.description', [
                'product' => $product->name,
                'card'    => $card->name,
                'zone'    => $quote['zone']?->name ?? __('logistics::rates.charge.everywhere'),
            ]).$measure,
            'quantity'    => 1,
            'price_unit'  => $quote['price'],
            'discount'    => 0,
            'is_billable' => true,
        ]));
    }

    /**
     * Active cards valid on the date, the shipment's own service type first,
     * then the most recently started, then the oldest card.
     *
     * @return Collection<int, RateCard>
     */
    protected function cardsFor(int $companyId, ?int $serviceTypeId, string $on): Collection
    {
        return RateCard::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('valid_from')->orWhereDate('valid_from', '<=', $on))
            ->where(fn ($query) => $query->whereNull('valid_until')->orWhereDate('valid_until', '>=', $on))
            ->where(fn ($query) => $query->whereNull('service_type_id')->when($serviceTypeId, fn ($query) => $query->orWhere('service_type_id', $serviceTypeId)))
            ->orderByRaw('service_type_id IS NULL')
            ->orderByRaw('valid_from IS NULL')
            ->orderByDesc('valid_from')
            ->orderBy('id')
            ->get();
    }

    /**
     * Cargo totals read from the lines, past the scopes and by the shipment's
     * key, so the price never depends on whether totals were recalculated.
     */
    protected function measure(Shipment $shipment, RateBasis $basis): float
    {
        $column = match ($basis) {
            RateBasis::WEIGHT => 'weight_kg',
            RateBasis::VOLUME => 'volume_m3',
            RateBasis::FLAT   => null,
        };

        if ($column === null) {
            return 0.0;
        }

        return round((float) ShipmentLine::withoutGlobalScopes()->where('shipment_id', $shipment->id)->sum($column), 3);
    }

    /**
     * Country, state and postal code of the delivery address, else of the
     * customer. Read by the shipment's own keys, past the scopes.
     *
     * @return array{0: ?int, 1: ?int, 2: ?string}
     */
    protected function destination(Shipment $shipment): array
    {
        $partnerId = $shipment->delivery_address_id ?: $shipment->customer_id;

        $partner = $partnerId
            ? Partner::withoutGlobalScopes()->whereKey($partnerId)->first(['id', 'country_id', 'state_id', 'zip'])
            : null;

        return [
            $partner?->country_id !== null ? (int) $partner->country_id : null,
            $partner?->state_id !== null ? (int) $partner->state_id : null,
            $partner?->zip,
        ];
    }
}
