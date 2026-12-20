<?php

namespace Systems365\Manufacturing\Http\Controllers\API\V1;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\QueryParam;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\ResponseFromApiResource;
use Knuckles\Scribe\Attributes\Subgroup;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\Exceptions\InvalidFilterValue;
use Spatie\QueryBuilder\QueryBuilder;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Manufacturing\Http\Resources\V1\OrderResource;
use Systems365\Manufacturing\Models\Move;
use Systems365\Manufacturing\Models\Order;

#[Group('Manufacturing API Management')]
#[Subgroup('Manufacturing orders', 'Read manufacturing orders')]
#[Authenticated]
class OrderController extends Controller
{
    #[Endpoint('List manufacturing orders', 'Manufacturing orders of the company named by X-Company-Id that the person may see, earliest scheduled first, with their planned raw materials (components).')]
    #[QueryParam('filter[scheduled]', 'string', 'today, or a date (YYYY-MM-DD): orders scheduled to start that day, in the application time zone.', required: false, example: 'today')]
    #[QueryParam('filter[state]', 'string', 'Comma-separated states. </br></br><b>Available options:</b> draft, confirmed, progress, to_close, done, cancel', required: false, example: 'confirmed,progress')]
    #[QueryParam('per_page', 'int', 'Orders per page, at most 100.', required: false, example: 25)]
    #[QueryParam('page', 'int', 'Page number', example: 1)]
    #[ResponseFromApiResource(OrderResource::class, Order::class, collection: true, paginate: 25)]
    #[Response(status: 403, description: 'Forbidden', content: '{"message": "This action is unauthorized."}')]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function index(Request $request): AnonymousResourceCollection
    {
        // The web list's own rule: the order policy for that company, which
        // also refuses when the company's Manufacturing module is off.
        Gate::authorize('viewAny', Order::class);

        // Order::query() keeps the company and ownership scopes, so the app
        // lists exactly the orders the person sees on the web.
        $orders = QueryBuilder::for(Order::query()->with(['product', 'uom']))
            ->allowedFilters(
                AllowedFilter::callback('scheduled', fn (Builder $query, $value) => $query->whereBetween('started_at', $this->dayBounds($value))),
                AllowedFilter::exact('state'),
            )
            ->allowedSorts('started_at', 'id', 'name')
            ->defaultSort('started_at', 'id')
            ->paginate(min(max((int) $request->integer('per_page', 25), 1), 100))
            ->withQueryString();

        $this->loadComponents($orders->getCollection());

        return OrderResource::collection($orders);
    }

    /**
     * The planned raw materials of the listed orders, in one query. Read
     * past the scopes by the orders' own keys, as the order recomputes do
     * (2026-11-26): a person who sees only their own records would
     * otherwise get an order with its components silently missing.
     * Cancelled moves are no longer part of the plan.
     *
     * @param  Collection<int, Order>  $orders
     */
    protected function loadComponents(Collection $orders): void
    {
        $moves = Move::withoutGlobalScopes()
            ->whereIn('raw_material_order_id', $orders->modelKeys())
            ->where('state', '!=', MoveState::CANCELED)
            ->with([
                'product' => fn ($query) => $query->withoutGlobalScopes(),
                'uom'     => fn ($query) => $query->withoutGlobalScopes(),
            ])
            ->orderBy('id')
            ->get()
            ->groupBy('raw_material_order_id');

        $orders->each(fn (Order $order) => $order->setRelation('rawMaterialMoves', $moves->get($order->id, new EloquentCollection)));
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function dayBounds(mixed $value): array
    {
        $value = is_array($value) ? null : (string) $value;

        if ($value === 'today') {
            return [today()->startOfDay(), today()->endOfDay()];
        }

        if ($value !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && ($day = Carbon::createFromFormat('!Y-m-d', $value)) !== false) {
            return [$day->copy()->startOfDay(), $day->copy()->endOfDay()];
        }

        // Spatie's InvalidFilterValue is a plain exception (a 500); an
        // unreadable day is the caller's mistake, so it answers 400 like
        // the package's own unknown-filter refusal.
        throw new BadRequestHttpException(InvalidFilterValue::make($value ?? '')->getMessage());
    }
}
