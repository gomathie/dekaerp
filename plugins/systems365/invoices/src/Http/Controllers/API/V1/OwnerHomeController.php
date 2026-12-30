<?php

namespace Systems365\Invoice\Http\Controllers\API\V1;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\QueryParam;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\Subgroup;
use Systems365\Account\Enums\PaymentType;
use Systems365\Invoice\Filament\Overview\OverviewRegistry;
use Systems365\Invoice\Filament\Pages\Overview;
use Systems365\Invoice\Filament\Widgets\OverviewBoard;
use Systems365\Invoice\Filament\Widgets\OverviewCashFlowChart;
use Systems365\Support\Filament\Contributions\DashboardCardRegistry;
use Systems365\Support\Filament\Contributions\HomeBlockRegistry;
use Systems365\Support\Filament\DashboardPeriod;
use Systems365\Support\Filament\DashboardTrend;
use Systems365\Support\Support\WebSession;

/**
 * The owner's home screen in the mobile app (2026-12-19): the web Overview's
 * own figures and Needs attention list. Nothing is computed here; a section
 * the person may not see on the web is absent.
 */
#[Group('Invoice API Management')]
#[Subgroup('Owner home', 'Today\'s figures and what needs attention, from the web Overview')]
#[Authenticated]
class OwnerHomeController extends Controller
{
    /**
     * Where the app sends an item, when that differs from its own key: both
     * are decisions, taken on the app's Approvals screen.
     */
    protected const APPROVAL_KEYS = ['purchase_orders_to_approve', 'vehicle_bookings_waiting'];

    /** The day's movements the app shows beside yesterday's (app agent, 2026-12-26). */
    protected const YESTERDAY_FIGURES = ['sales', 'cash_in', 'cash_out'];

    #[Endpoint('Needs attention', 'The open items of the web Overview for the company named by X-Company-Id. id is a stable name; type names the app screen (approvals, overdue_invoices, transfers_ready) or repeats the id. Labels are in the person\'s language. No web address is sent.')]
    #[Response(status: 200, description: 'Open items', content: '{"data":[{"id":"overdue_invoices","type":"overdue_invoices","label":"3 customer invoices overdue","count":3},{"id":"purchase_orders_to_approve","type":"approvals","label":"1 purchase order to approve","count":1}]}')]
    #[Response(status: 403, description: 'No dashboard', content: '{"message": "This action is unauthorized."}')]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function attention(Request $request): JsonResponse
    {
        return $this->asOverview($request, fn (): array => $this->attentionList(OverviewRegistry::attentionItems()));
    }

    #[Endpoint('Today', 'Today\'s money in the company currency, as text: sales invoiced, cash in, cash out and what customers owe now, with yesterday\'s sales, cash in and cash out beside them. Then one block per module the person may see in this company: factory (bags produced today and yesterday, finished bags expected on the floor, batches on hold), gate (gate sales amount and bags loaded today and yesterday, loads waiting for an invoice, money still held) and trips (trips on the road, shipments delivered and failed today and yesterday, vehicles out). A figure or block the person may not see is left out. Days follow the application time zone.')]
    #[Response(status: 200, description: 'Today\'s figures', content: '{"data":{"currency":"GHS","as_of":"2026-12-19T14:05:00+00:00","sales":"12450.00","cash_in":"8200.00","cash_out":"1350.00","owed_to_you":"48200.00","yesterday":{"sales":"10100.00","cash_in":"7600.00","cash_out":"900.00"},"factory":{"produced":{"today":"1200","yesterday":"1150"},"uom":"bags","stock":"640","held_batches":2},"gate":{"sales":{"today":"3600.00","yesterday":"3150.00"},"loads":{"today":"420","yesterday":"380"},"waiting_invoice":1,"money_held":"850.00"},"trips":{"on_road":3,"delivered":{"today":12,"yesterday":15},"failed":{"today":1,"yesterday":0},"vehicles_out":3}}}')]
    #[Response(status: 403, description: 'No dashboard', content: '{"message": "This action is unauthorized."}')]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function today(Request $request): JsonResponse
    {
        return $this->asOverview($request, function (): array {
            $money = fn (array $figures): array => array_map(fn (float $amount): string => number_format($amount, 2, '.', ''), $figures);
            $yesterday = today()->subDay();

            // Yesterday is today's own registered closures over yesterday's
            // range, so the two can never be worked out differently. Only the
            // day's movements: "owed to you" is a balance now, not a day's.
            $yesterdayFigures = array_intersect_key(
                OverviewRegistry::todayFigures($yesterday->copy()->startOfDay(), $yesterday->copy()->endOfDay()),
                array_flip(self::YESTERDAY_FIGURES),
            );

            return [
                'currency' => current_company()?->currency?->name,
                'as_of'    => now()->toIso8601String(),
                ...$money(OverviewRegistry::todayFigures(today()->startOfDay(), today()->endOfDay())),
                ...($yesterdayFigures === [] ? [] : ['yesterday' => $money($yesterdayFigures)]),
                // Water factory and Logistics blocks, each registered by its
                // module with its own web rule; absent when not allowed.
                ...HomeBlockRegistry::for((int) current_company_id(), today(), $yesterday),
            ];
        });
    }

    #[Endpoint('Overview board', 'The web Overview board for the company named by X-Company-Id, tab by tab: the groups the person may see, then the chosen group\'s figure cards, Needs attention, money in and out and six-month charts. Every figure is the web board\'s own text; nothing is computed for the app. A section the person may not see is absent; money in and out needs the money switch and the cash chart. No web address is sent: key names the item.')]
    #[QueryParam('group', 'string', 'all, sales-purchases, operations or accounting. A group the person has nothing in answers 404.', required: false, example: 'all')]
    #[QueryParam('start_date', 'string', 'Start of the period (Y-m-d). Default: the year to date, as on the web.', required: false, example: '2026-01-01')]
    #[QueryParam('end_date', 'string', 'End of the period (Y-m-d), on or after start_date.', required: false, example: '2026-12-29')]
    #[Response(status: 200, description: 'The board', content: '{"data":{"group":"sales-purchases","groups":[{"key":"all","label":"All"},{"key":"sales-purchases","label":"Sales & purchases","sections":["sales","purchases","invoices"]}],"period":{"start":"2026-01-01","end":"2026-12-29"},"figures":[{"key":"sales.1","section":"sales","module":"Sales","label":"Revenue","value":"GH₵ 12,450.00","note":null,"tone":null,"trend":null}],"attention":[{"id":"overdue_invoices","type":"overdue_invoices","label":"3 customer invoices overdue","count":3}],"money":{"currency":"GHS","in":8200,"out":1350},"charts":[{"key":"sales","module":"Sales","title":"Revenue","summary":"GH₵ 48,000 in six months","months":[{"month":"2026-07","label":"Jul","value":4200,"axis_value":"4200"}]}]}}')]
    #[Response(status: 403, description: 'No dashboard', content: '{"message": "This action is unauthorized."}')]
    #[Response(status: 404, description: 'Group not visible', content: '{"message": "Not Found"}')]
    public function overview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'group'      => ['nullable', 'string', 'max:40'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date'   => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);

        return $this->asOverview($request, function () use ($validated): array {
            $groups = OverviewRegistry::groups();
            $group = $validated['group'] ?? 'all';

            // Only a tab the web would show this person; anything else is
            // one 404, so the app cannot probe for hidden sections.
            abort_unless($group === 'all' || isset($groups[$group]), 404);

            $filters = array_filter([
                'start_date' => $validated['start_date'] ?? null,
                'end_date'   => $validated['end_date'] ?? null,
                'sections'   => $group === 'all' ? null : $groups[$group],
            ]);

            // The web board's own reader (OverviewBoard::boardFor()); the All
            // tab's module cards are OverviewModuleCards' list, read the same
            // way, so the app shows what both widgets show.
            $board = OverviewBoard::boardFor($filters);
            $figures = $group === 'all'
                ? OverviewBoard::groupFigures($board['panels'], DashboardCardRegistry::visible($filters), [])
                : $board['kpis'];

            [$defaultStart, $defaultEnd] = DashboardPeriod::defaultRange();
            $start = isset($filters['start_date']) ? Carbon::parse($filters['start_date'])->startOfDay() : $defaultStart;
            $end = isset($filters['end_date']) ? Carbon::parse($filters['end_date'])->endOfDay() : $defaultEnd;

            $charts = $group === 'all'
                ? ($board['salesChart'] ? ['sales' => $board['salesChart'] + ['module' => $board['panels']['sales']['label'] ?? '']] : [])
                : array_combine($board['chartKeys'], $board['charts']);

            return [
                'group'     => $group,
                'groups'    => [
                    ['key' => 'all', 'label' => __('invoices::filament/pages/overview.filters.all-sections')],
                    ...array_map(fn (string $key, array $sections): array => [
                        'key'      => $key,
                        'label'    => __('invoices::filament/pages/overview.groups.'.$key),
                        'sections' => $sections,
                    ], array_keys($groups), $groups),
                ],
                'period'    => ['start' => $start->toDateString(), 'end' => $end->toDateString()],
                'figures'   => array_map(fn (array $figure): array => [
                    'key'     => $figure['key'],
                    'section' => explode('.', $figure['key'])[0],
                    'module'  => $figure['module'],
                    'label'   => $figure['label'],
                    'value'   => $figure['value'],
                    'note'    => $figure['note'],
                    'tone'    => $figure['tone'],
                    'trend'   => $figure['trend'] === null ? null : array_map('strval', array_intersect_key((array) $figure['trend'], array_flip(['text', 'direction']))),
                ], $figures),
                'attention' => $this->attentionList(OverviewRegistry::attentionItems($group === 'all' ? null : $groups[$group])),
                // The board shows money in and out only beside Invoices, and
                // only when the cash chart may be seen; same rule here.
                'money'     => $board['showCashFlow'] ? [
                    'currency' => current_company()?->currency?->name,
                    'in'       => OverviewCashFlowChart::moneyOver(PaymentType::RECEIVE, $start, $end),
                    'out'      => OverviewCashFlowChart::moneyOver(PaymentType::SEND, $start, $end),
                ] : null,
                'charts'    => array_values(array_map(fn (string $key, array $chart): array => [
                    'key'     => $key,
                    'module'  => (string) ($chart['module'] ?? ''),
                    'title'   => (string) $chart['title'],
                    'summary' => (string) $chart['summary'],
                    'months'  => array_map(fn (array $month, int $index): array => [
                        'month'      => $month[0]->format('Y-m'),
                        'label'      => (string) ($chart['labels'][$index] ?? ''),
                        'value'      => (float) ($chart['values'][$index] ?? 0),
                        'axis_value' => (string) ($chart['display'][$index] ?? DashboardTrend::axisValue((float) ($chart['values'][$index] ?? 0))),
                    ], DashboardTrend::months(), array_keys(DashboardTrend::months())),
                ], array_keys($charts), $charts)),
            ];
        });
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array{id: string, type: string, label: string, count: int}>
     */
    protected function attentionList(array $items): array
    {
        return collect($items)
            // An item without a key cannot be told apart by the app.
            ->filter(fn (array $item): bool => filled($item['key'] ?? null))
            ->map(fn (array $item): array => [
                'id'    => $item['key'],
                'type'  => in_array($item['key'], self::APPROVAL_KEYS, true) ? 'approvals' : $item['key'],
                'label' => $item['label'],
                'count' => (int) $item['count'],
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Closure(): array<int|string, mixed>  $data
     */
    protected function asOverview(Request $request, Closure $data): JsonResponse
    {
        return WebSession::during($request->user(), function () use ($data): JsonResponse {
            abort_unless(Overview::isAvailable() && Overview::canAccess(), 403);

            return response()->json(['data' => $data()]);
        });
    }
}
