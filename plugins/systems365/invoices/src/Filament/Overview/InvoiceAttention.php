<?php

namespace Systems365\Invoice\Filament\Overview;

use Illuminate\Database\Eloquent\Builder;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\InvoiceResource;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\BillResource;
use Systems365\Invoice\Models\Invoice;
use Systems365\Partner\Models\Partner;
use Systems365\Security\Filament\Resources\CompanyResource;
use Systems365\Support\Filament\DashboardAccess;

/**
 * What needs someone today in Invoices (user, 2026-11-13: "Needs attention"
 * on the Overview and a one-line summary in the greeting, after finance
 * dashboards on Dribbble). Today's state, not the dashboard's date filter:
 * an invoice overdue since last quarter still needs chasing.
 */
class InvoiceAttention
{
    /**
     * @return list<array{key: string, label: string, count: int, url: ?string, tone: string}>
     */
    public static function items(): array
    {
        $today = now()->toDateString();

        $overdueInvoices = static::open(MoveType::OUT_INVOICE)
            ->whereDate('invoice_date_due', '<', $today)
            ->count();

        $overdueBills = static::open(MoveType::IN_INVOICE)
            ->whereDate('invoice_date_due', '<', $today)
            ->count();

        $billsDueSoon = static::open(MoveType::IN_INVOICE)
            ->whereDate('invoice_date_due', '>=', $today)
            ->whereDate('invoice_date_due', '<=', now()->addDays(7)->toDateString())
            ->count();

        // Customer invoices still in draft (TRACE365, 2026-11-25): two orders
        // had their invoices left in draft, so the revenue was missing and
        // "All clear" said nothing. Every draft counts, whatever its date.
        $drafts = static::drafts();
        $draftCount = $drafts->count();
        $draftTotal = $draftCount > 0 ? (float) $drafts->sum('amount_total_signed') : 0.0;

        $invoiceUrl = InvoiceResource::canViewAny() ? InvoiceResource::getUrl('index') : null;
        $billUrl = BillResource::canViewAny() ? BillResource::getUrl('index') : null;

        return [
            [
                'key'   => 'overdue_invoices',
                'label' => trans_choice('invoices::filament/pages/overview.attention.overdue-invoices', $overdueInvoices, ['count' => $overdueInvoices]),
                'count' => $overdueInvoices,
                'url'   => $invoiceUrl,
                'tone'  => 'warning',
            ],
            [
                'key'   => 'draft_invoices',
                // The amount only for someone whose money switch is on.
                'label' => DashboardAccess::mayViewMoney()
                    ? trans_choice('invoices::filament/pages/overview.attention.draft-invoices-amount', $draftCount, [
                        'count'  => $draftCount,
                        'amount' => compact_money($draftTotal, current_company()?->currency?->name),
                    ])
                    : trans_choice('invoices::filament/pages/overview.attention.draft-invoices', $draftCount, ['count' => $draftCount]),
                'count' => $draftCount,
                'url'   => InvoiceResource::canViewAny() ? InvoiceResource::getUrl('index', ['activeTableView' => 'draft']) : null,
                'tone'  => 'info',
            ],
            [
                'key'   => 'overdue_bills',
                'label' => trans_choice('invoices::filament/pages/overview.attention.overdue-bills', $overdueBills, ['count' => $overdueBills]),
                'count' => $overdueBills,
                'url'   => $billUrl,
                'tone'  => 'danger',
            ],
            [
                'key'   => 'bills_due_soon',
                'label' => trans_choice('invoices::filament/pages/overview.attention.bills-due-soon', $billsDueSoon, ['count' => $billsDueSoon]),
                'count' => $billsDueSoon,
                'url'   => $billUrl,
                'tone'  => 'info',
            ],
            ...static::missingLogo(),
        ];
    }

    /**
     * "Add your company logo" (user, 2026-12-03: logos on documents, like
     * Zoho). 4 of 7 production companies printed without one and nothing
     * told them. Shown only to someone who may open the company's edit page,
     * the only person who can act on it: asked through that page's own rule
     * (`CompanyResource::canEdit()`), so the link never leads to a refusal.
     * The logo is the company contact's picture, which
     * `PrintedDocument::logo()` prints.
     *
     * @return list<array{key: string, label: string, count: int, url: ?string, tone: string}>
     */
    protected static function missingLogo(): array
    {
        $company = current_company();

        if (! $company || ! auth()->check() || ! class_exists(CompanyResource::class)) {
            return [];
        }

        $record = CompanyResource::getModel()::query()->find($company->getKey());

        if (! $record || ! CompanyResource::canEdit($record)) {
            return [];
        }

        // Read past the scopes by the company's own key: the company's contact
        // may be filed under the company itself, which a scoped read can miss.
        $logo = Partner::withoutGlobalScopes()->whereKey($company->partner_id)->value('avatar');

        if (filled($logo)) {
            return [];
        }

        return [[
            'key'   => 'missing_logo',
            'label' => __('invoices::filament/pages/overview.attention.missing-logo'),
            'count' => 1,
            'url'   => CompanyResource::getUrl('edit', ['record' => $record]),
            'tone'  => 'info',
        ]];
    }

    /**
     * @return list<array{label: string, url: string, icon: string}>
     */
    public static function actions(): array
    {
        $actions = [];

        if (InvoiceResource::canCreate()) {
            $actions[] = [
                'label' => __('invoices::filament/pages/overview.actions.new-invoice'),
                'url'   => InvoiceResource::getUrl('create'),
                'icon'  => 'heroicon-m-document-plus',
            ];
        }

        if (BillResource::canCreate()) {
            $actions[] = [
                'label' => __('invoices::filament/pages/overview.actions.new-bill'),
                'url'   => BillResource::getUrl('create'),
                'icon'  => 'heroicon-m-receipt-percent',
            ];
        }

        return $actions;
    }

    /** Customer invoices not yet confirmed; company scope applies through the model. */
    protected static function drafts(): Builder
    {
        return Invoice::query()
            ->where('move_type', MoveType::OUT_INVOICE)
            ->where('state', MoveState::DRAFT);
    }

    /**
     * Posted and not fully paid; company scope applies through the model.
     * Public so Ask DEKA counts overdue invoices by this same rule.
     */
    public static function open(MoveType $type): Builder
    {
        return Invoice::query()
            ->where('move_type', $type)
            ->where('state', MoveState::POSTED)
            ->whereIn('payment_state', ['not_paid', 'partial']);
    }
}
