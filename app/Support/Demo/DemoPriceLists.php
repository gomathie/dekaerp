<?php

namespace App\Support\Demo;

use Systems365\Product\Enums\PriceListKind;
use Systems365\Product\Models\CustomerPriceList;
use Systems365\Product\Models\PriceList;
use Systems365\Product\Models\PriceListItem;

/**
 * Customer price lists (plan 06, any profile). Reads the profile's extras
 * key `price_lists`: a list of
 * ['name' => string, 'percentage' => ?float, 'items' => list<[product index,
 * minimum quantity, fixed price]>, 'customers' => list<customer index>].
 * A percentage makes a whole-catalogue list (-12 is 12% off); null makes a
 * per-item list. Lists, rows and assignments go through the models' own
 * hooks, which refuse another company's product or contact; prices are then
 * picked by PriceResolver like any list.
 */
class DemoPriceLists
{
    public function run(DemoPopulator $demo): string
    {
        $lists = $demo->profile()->extras()['price_lists'] ?? [];

        if ($lists === [] || ! $demo->installedPlugin('products')) {
            return 'skipped: this demo has no price lists.';
        }

        $companyId = $demo->company()->id;
        $products = $demo->profile()->products();
        $customers = $demo->profile()->customers();
        $created = 0;

        foreach ($lists as $definition) {
            if (PriceList::withoutGlobalScopes()->where('company_id', $companyId)->where('name', $definition['name'])->exists()) {
                continue;
            }

            $percentage = $definition['percentage'] ?? null;

            $list = PriceList::query()->create([
                'name'        => $definition['name'],
                'company_id'  => $companyId,
                'currency_id' => $demo->company()->currency_id,
                'kind'        => $percentage === null ? PriceListKind::PER_ITEM : PriceListKind::PERCENTAGE,
                'percentage'  => $percentage,
                'is_active'   => true,
            ]);

            foreach ($definition['items'] ?? [] as [$index, $minimum, $price]) {
                $product = $demo->product($products[$index][0]) ?? throw new \RuntimeException('Run the products section first.');

                PriceListItem::query()->create([
                    'price_list_id' => $list->id,
                    'product_id'    => $product->id,
                    'min_quantity'  => $minimum,
                    'fixed_price'   => $price,
                ]);
            }

            foreach ($definition['customers'] ?? [] as $index) {
                $customer = $demo->contact($customers[$index][0]) ?? throw new \RuntimeException('Run the contacts section first.');

                CustomerPriceList::query()->create(['partner_id' => $customer->id, 'price_list_id' => $list->id]);
            }

            $created++;
        }

        return $created === 0 ? 'skipped: price lists already there.' : "{$created} price list(s) with their customers.";
    }
}
