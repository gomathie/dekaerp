<?php

namespace Systems365\Product\Http\Controllers\API\V1;

use Illuminate\Support\Facades\Gate;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\QueryParam;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\ResponseFromApiResource;
use Knuckles\Scribe\Attributes\Subgroup;
use Knuckles\Scribe\Attributes\UrlParam;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;
use Systems365\Product\Http\Resources\V1\PriceListResource;
use Systems365\Product\Models\PriceList;

/**
 * Read-only price lists (plan 11 PL-7). Create and update stay on the
 * screens: PL-Q8 waits.
 */
#[Group('Product API Management')]
#[Subgroup('Price lists', 'Read customer price lists')]
#[Authenticated]
class PriceListController extends Controller
{
    #[Endpoint('List price lists', 'Retrieve a paginated list of price lists with filtering and sorting')]
    #[QueryParam('include', 'string', 'Comma-separated list of relationships to include. </br></br><b>Available options:</b> currency, creator, company, items, items.product', required: false, example: 'currency,items')]
    #[QueryParam('filter[id]', 'string', 'Comma-separated list of IDs to filter by', required: false, example: 'No-example')]
    #[QueryParam('filter[name]', 'string', 'Filter by price list name (partial match)', required: false, example: 'No-example')]
    #[QueryParam('filter[currency_id]', 'string', 'Comma-separated list of currency IDs to filter by', required: false, example: 'No-example')]
    #[QueryParam('sort', 'string', 'Sort field', example: 'name')]
    #[QueryParam('page', 'int', 'Page number', example: 1)]
    #[ResponseFromApiResource(PriceListResource::class, PriceList::class, collection: true, paginate: 10)]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function index()
    {
        Gate::authorize('viewAny', PriceList::class);

        $priceLists = QueryBuilder::for(PriceList::class)
            ->allowedFilters(
                AllowedFilter::exact('id'),
                AllowedFilter::partial('name'),
                AllowedFilter::exact('currency_id'),
                AllowedFilter::exact('kind'),
                AllowedFilter::exact('is_active'),
            )
            ->allowedSorts('id', 'name', 'sort', 'created_at')
            ->allowedIncludes(
                'currency',
                'creator',
                'company',
                'items',
                'items.product',
            )
            ->paginate();

        return PriceListResource::collection($priceLists);
    }

    #[Endpoint('Show price list', 'Retrieve a specific price list by its ID')]
    #[UrlParam('id', 'integer', 'The price list ID', required: true, example: 1)]
    #[QueryParam('include', 'string', 'Comma-separated list of relationships to include. </br></br><b>Available options:</b> currency, creator, company, items, items.product', required: false, example: 'items')]
    #[ResponseFromApiResource(PriceListResource::class, PriceList::class)]
    #[Response(status: 404, description: 'Price list not found', content: '{"message": "Resource not found."}')]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function show(string $id)
    {
        $priceList = QueryBuilder::for(PriceList::whereKey($id))
            ->allowedIncludes(
                'currency',
                'creator',
                'company',
                'items',
                'items.product',
            )
            ->firstOrFail();

        Gate::authorize('view', $priceList);

        return new PriceListResource($priceList);
    }
}
