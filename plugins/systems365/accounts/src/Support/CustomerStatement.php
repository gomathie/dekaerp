<?php

namespace Systems365\Account\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Systems365\Account\Enums\AccountType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\MoveLine;
use Systems365\Support\Support\PrintedDocument;
use Systems365\Support\Support\ReportPdf;

/**
 * The customer statement attached to an invoice email (invoice parity plan IZ-D2, user
 * "accept all", 2026-12-11; Zoho's "Attach customer statement"): what this
 * customer still owes this company, document by document, with the same
 * ageing buckets as Aged receivables.
 *
 * Built from the invoice, never from the request: its own company, its own
 * customer (the commercial partner and the contact itself), its own
 * currency. Every read filters the company explicitly past the global
 * scopes, so it is the same whoever sends it, and no other company's or
 * customer's line can appear. Open receivable lines only, posted only, the
 * rules AgedBalanceReport uses: invoices add, credit notes and payments not
 * yet matched subtract, so the total is what the customer really owes.
 */
class CustomerStatement
{
    public const LANG = 'accounts::statement';

    /** Days per ageing bucket, as Aged receivables shows by default. */
    public const PERIOD = 30;

    /**
     * @return array<string, mixed> a report array for `support::pdfs.report`
     */
    public static function data(Move $invoice, ?Carbon $asOf = null): array
    {
        $asOf = ($asOf ?? today())->copy()->startOfDay();
        $invoice->loadMissing(['company.partner.country', 'company.partner.state', 'partner', 'commercialPartner', 'currency']);

        $customer = $invoice->commercialPartner ?? $invoice->partner;
        $currency = $invoice->currency?->name;
        $money = fn (float $amount): string => money($amount, $currency);

        $buckets = array_fill_keys(['current', 'period_1', 'period_2', 'period_3', 'older'], 0.0);
        $rows = [];
        $total = 0.0;

        foreach (static::openLines($invoice) as $line) {
            $due = static::dueDate($line);
            $daysOverdue = $due ? (int) Carbon::parse($due)->startOfDay()->diffInDays($asOf, false) : 0;
            $balance = (float) $line->amount_residual_currency;

            $bucket = match (true) {
                $daysOverdue <= 0                   => 'current',
                $daysOverdue <= self::PERIOD        => 'period_1',
                $daysOverdue <= self::PERIOD * 2    => 'period_2',
                $daysOverdue <= self::PERIOD * 3    => 'period_3',
                default                             => 'older',
            };

            $buckets[$bucket] += $balance;
            $total += $balance;

            $rows[] = ['kind' => 'row', 'cells' => [
                ($line->move?->invoice_date ?? $line->date)?->translatedFormat('d M Y'),
                (string) ($line->move?->name ?? ''),
                $due ? Carbon::parse($due)->translatedFormat('d M Y') : null,
                $daysOverdue > 0 && $balance > 0 ? (string) $daysOverdue : '',
                $money((float) $line->amount_currency),
                $money($balance),
            ]];
        }

        $report = ReportPdf::make(
            __(self::LANG.'.title'),
            [
                __(self::LANG.'.customer', ['name' => (string) ($customer?->name ?? '')]),
                __(self::LANG.'.as-of', ['date' => $asOf->translatedFormat('d M Y')]),
                __(self::LANG.'.currency', ['currency' => (string) $currency]),
            ],
            [
                [
                    'columns' => [
                        ['label' => __(self::LANG.'.columns.date'), 'end' => false],
                        ['label' => __(self::LANG.'.columns.number'), 'end' => false],
                        ['label' => __(self::LANG.'.columns.due'), 'end' => false],
                        ['label' => __(self::LANG.'.columns.days-overdue'), 'end' => true],
                        ['label' => __(self::LANG.'.columns.amount'), 'end' => true],
                        ['label' => __(self::LANG.'.columns.balance'), 'end' => true],
                    ],
                    'rows'  => $rows,
                    'total' => ['label' => __(self::LANG.'.total'), 'cells' => [null, null, null, null, null, $money($total)]],
                    'empty' => __(self::LANG.'.empty'),
                ],
                [
                    'heading' => __(self::LANG.'.ageing'),
                    'columns' => array_map(fn (string $key): array => ['label' => __(self::LANG.'.buckets.'.$key, ['days' => self::PERIOD]), 'end' => true], [...array_keys($buckets), 'total']),
                    'rows'    => [['kind' => 'row', 'cells' => array_map($money, [...array_values($buckets), $total])]],
                    'note'    => __(self::LANG.'.note'),
                ],
            ],
            (string) ($customer?->name ?? ''),
        );

        // The invoice's company, not the session's: a Super Admin sending
        // another company's invoice must print that company's header and logo.
        $report['company'] = PrintedDocument::company($invoice->company);
        $report['accent'] = PrintedDocument::accent($invoice->company);

        return $report;
    }

    /**
     * The customer's open receivable lines in the invoice's company and
     * currency, oldest first.
     *
     * @return Collection<int, MoveLine>
     */
    public static function openLines(Move $invoice): Collection
    {
        $partnerIds = array_values(array_unique(array_filter([
            (int) $invoice->commercial_partner_id,
            (int) $invoice->partner_id,
        ])));

        if (! $invoice->currency_id) {
            return collect();
        }

        return static::openReceivableLines((int) $invoice->company_id, $partnerIds, (int) $invoice->currency_id);
    }

    /**
     * A customer's open receivable lines in one company, posted only, oldest
     * first; in one currency when one is given. The one reader of "what this
     * customer still owes": the statement uses it per invoice currency, and
     * the customer balance API (mobile app, 2026-12-18) across currencies in
     * the company's own amounts. The company is filtered explicitly past the
     * scopes, so the answer is the same whoever asks, and another company's
     * line never counts.
     *
     * @param  array<int, int>  $partnerIds
     * @return Collection<int, MoveLine>
     */
    public static function openReceivableLines(int $companyId, array $partnerIds, ?int $currencyId = null): Collection
    {
        if ($partnerIds === [] || $companyId < 1) {
            return collect();
        }

        return MoveLine::withoutGlobalScopes()
            ->select('accounts_account_move_lines.*')
            ->join('accounts_account_moves', 'accounts_account_move_lines.move_id', '=', 'accounts_account_moves.id')
            ->join('accounts_accounts', 'accounts_account_move_lines.account_id', '=', 'accounts_accounts.id')
            ->where('accounts_account_moves.company_id', $companyId)
            ->where('accounts_account_moves.state', MoveState::POSTED)
            ->where('accounts_accounts.account_type', AccountType::ASSET_RECEIVABLE)
            ->when($currencyId !== null, fn ($query) => $query
                ->where('accounts_account_move_lines.currency_id', $currencyId)
                ->where('accounts_account_move_lines.amount_residual_currency', '!=', 0))
            ->when($currencyId === null, fn ($query) => $query
                ->where('accounts_account_move_lines.amount_residual', '!=', 0))
            ->whereIn('accounts_account_move_lines.partner_id', $partnerIds)
            ->where('accounts_account_move_lines.reconciled', false)
            ->with(['move' => fn ($query) => $query->withoutGlobalScopes()])
            ->orderBy('accounts_account_move_lines.date')
            ->orderBy('accounts_account_move_lines.id')
            ->get();
    }

    /**
     * When a line falls due: its own maturity, else the invoice's due date,
     * else the entry date. The statement's ageing and the balance API's
     * "overdue" both read this.
     */
    public static function dueDate(MoveLine $line): mixed
    {
        return $line->date_maturity ?? $line->move?->invoice_date_due ?? $line->date;
    }

    public static function fileName(Move $invoice): string
    {
        $customer = $invoice->commercialPartner?->name ?? $invoice->partner?->name ?? 'customer';

        return __(self::LANG.'.file', ['name' => $customer]);
    }
}
