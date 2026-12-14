<?php

namespace Systems365\Assistant\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Assistant\Ai\ToolContext;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\InvoiceResource;
use Systems365\Invoice\Filament\Overview\InvoiceAttention;
use Systems365\Invoice\Filament\Pages\Invoices;
use Systems365\Invoice\Models\Invoice;
use Systems365\Support\Filament\DashboardCurrency;

/**
 * Overdue and draft customer invoices of the current company (phase A3).
 *
 * Offered only to someone who may open the Invoices dashboard
 * (Invoices::canAccess(): the module, the page permission and the money
 * switch), and counted by the dashboard's own rule (InvoiceAttention::open()).
 * The company scope applies through the model, as the signed-in user. Only
 * figures leave DEKA, never a customer's name or a note: the table of the
 * oldest overdue invoices (with names) goes to the panel only, through
 * ToolContext::addTable(), never into the text returned to the model.
 */
class OverdueInvoices implements Tool
{
    public function __construct(protected ToolContext $context) {}

    public static function available(): bool
    {
        return class_exists(Invoices::class) && Invoices::canAccess();
    }

    public function description(): Stringable|string
    {
        return 'Count this company\'s overdue customer invoices today, with the amount still owed in the company currency, and the number of draft invoices not yet confirmed.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function handle(Request $request): Stringable|string
    {
        if (! static::available()) {
            return 'This person may not see invoice figures.';
        }

        $this->context->markCompanyData();

        $overdue = InvoiceAttention::open(MoveType::OUT_INVOICE)->whereDate('invoice_date_due', '<', now()->toDateString());
        $count = (clone $overdue)->count();
        $owed = abs((float) DashboardCurrency::whereRateIsUsable(clone $overdue, 'accounts_account_moves', 'invoice_currency_rate')->sum('amount_residual_signed'));
        $drafts = Invoice::query()->where('move_type', MoveType::OUT_INVOICE)->where('state', MoveState::DRAFT)->count();

        $this->context->addResourceSource(__('assistant::assistant.sources.invoices'), InvoiceResource::class);
        $this->context->addFigure(__('assistant::assistant.figures.overdue'), (string) $count, InvoiceResource::class);
        $this->context->addFigure(__('assistant::assistant.figures.owed'), money($owed, current_company()?->currency?->name));
        $this->context->addFigure(__('assistant::assistant.figures.drafts'), (string) $drafts, InvoiceResource::class);

        if ($count > 0) {
            $this->context->addTable(
                __('assistant::assistant.tables.overdue'),
                [__('assistant::assistant.tables.number'), __('assistant::assistant.tables.customer'), __('assistant::assistant.tables.due'), __('assistant::assistant.tables.days-late'), __('assistant::assistant.tables.owed')],
                (clone $overdue)
                    ->with(['partner:id,name', 'currency:id,name'])
                    ->orderBy('invoice_date_due')
                    ->orderBy('id')
                    ->limit(ToolContext::MAX_TABLE_ROWS)
                    ->get()
                    ->map(fn (Invoice $invoice): array => [
                        (string) $invoice->name,
                        (string) ($invoice->partner?->name ?? ''),
                        (string) $invoice->invoice_date_due?->translatedFormat('j M Y'),
                        (string) (int) $invoice->invoice_date_due?->startOfDay()->diffInDays(today()),
                        money(abs((float) $invoice->amount_residual), $invoice->currency?->name),
                    ])
                    ->all(),
                $count,
                InvoiceResource::class,
            );
        }

        return implode("\n", [
            'Overdue customer invoices: '.$count,
            'Still owed on them: '.money($owed, current_company()?->currency?->name),
            'Draft customer invoices not yet confirmed: '.$drafts,
            'As of: '.now()->toDateString(),
        ]);
    }
}
