<?php

namespace Systems365\Invoice\Http\Controllers\API\V1;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\Subgroup;
use Systems365\Invoice\Filament\Overview\OverviewRegistry;
use Systems365\Invoice\Filament\Pages\Overview;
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

    #[Endpoint('Needs attention', 'The open items of the web Overview for the company named by X-Company-Id. id is a stable name; type names the app screen (approvals, overdue_invoices, transfers_ready) or repeats the id. Labels are in the person\'s language. No web address is sent.')]
    #[Response(status: 200, description: 'Open items', content: '{"data":[{"id":"overdue_invoices","type":"overdue_invoices","label":"3 customer invoices overdue","count":3},{"id":"purchase_orders_to_approve","type":"approvals","label":"1 purchase order to approve","count":1}]}')]
    #[Response(status: 403, description: 'No dashboard', content: '{"message": "This action is unauthorized."}')]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function attention(Request $request): JsonResponse
    {
        return $this->asOverview($request, fn (): array => collect(OverviewRegistry::attentionItems())
            // An item without a key cannot be told apart by the app.
            ->filter(fn (array $item): bool => filled($item['key'] ?? null))
            ->map(fn (array $item): array => [
                'id'    => $item['key'],
                'type'  => in_array($item['key'], self::APPROVAL_KEYS, true) ? 'approvals' : $item['key'],
                'label' => $item['label'],
                'count' => (int) $item['count'],
            ])
            ->values()
            ->all());
    }

    #[Endpoint('Today', 'Today\'s money in the company currency, as text: sales invoiced, cash in, cash out and what customers owe now. A figure the person may not see is left out. Days follow the application time zone.')]
    #[Response(status: 200, description: 'Today\'s figures', content: '{"data":{"currency":"GHS","as_of":"2026-12-19T14:05:00+00:00","sales":"12450.00","cash_in":"8200.00","cash_out":"1350.00","owed_to_you":"48200.00"}}')]
    #[Response(status: 403, description: 'No dashboard', content: '{"message": "This action is unauthorized."}')]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function today(Request $request): JsonResponse
    {
        return $this->asOverview($request, fn (): array => [
            'currency' => current_company()?->currency?->name,
            'as_of'    => now()->toIso8601String(),
            ...array_map(
                fn (float $amount): string => number_format($amount, 2, '.', ''),
                OverviewRegistry::todayFigures(today()->startOfDay(), today()->endOfDay()),
            ),
        ]);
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
