<?php

namespace App\Support\Demo;

use Systems365\Account\Enums\JournalType;
use Systems365\Account\Enums\PaymentStatus;
use Systems365\Account\Enums\PaymentType;
use Systems365\Account\Models\BankStatement;
use Systems365\Account\Models\BankStatementLine;
use Systems365\Account\Models\Payment;
use Systems365\Accounting\Services\BankReconciliation;
use Systems365\PluginManager\Support\PluginEntitlement;

/**
 * One bank statement in the DEKA template, imported and matched through
 * BankReconciliation, the same calls the Bank reconciliation page makes.
 * Three lines confirm demo customer payments and are matched; three are
 * left open (bank charges, an unknown deposit, a fee) so the Overview's
 * "Bank lines to reconcile" shows a figure.
 */
class DemoBank
{
    public const STATEMENT = 'DEMO bank statement';

    public function run(DemoPopulator $demo): string
    {
        $companyId = $demo->company()->id;

        if (! $demo->installedPlugin('accounting') || ! PluginEntitlement::enabledForCompany('accounting', $companyId)) {
            return 'skipped: Accounting is not available for this company.';
        }

        if (! $demo->user()->can(BankReconciliation::PERMISSION)) {
            return 'skipped: the demo user may not reconcile bank accounts.';
        }

        if (BankStatement::withoutGlobalScopes()->where('company_id', $companyId)->where('name', self::STATEMENT)->exists()) {
            return 'skipped: the demo bank statement is already there.';
        }

        $journal = $demo->journal(JournalType::BANK);

        if (! $journal) {
            return 'skipped: no bank journal yet: run the "accounting" section first.';
        }

        $payments = Payment::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('journal_id', $journal->id)
            ->where('payment_type', PaymentType::RECEIVE)
            ->whereIn('state', [PaymentStatus::IN_PROCESS, PaymentStatus::PAID])
            ->whereNotIn('id', BankStatementLine::withoutGlobalScopes()->whereNotNull('payment_id')->select('payment_id'))
            ->with('partner')
            ->orderByDesc('date')
            ->limit(3)
            ->get();

        if ($payments->isEmpty()) {
            return 'skipped: no customer payments in the bank yet: run the "sales" section first.';
        }

        $lines = [];

        foreach ($payments->values() as $index => $payment) {
            $lines[] = [$payment->date->toDateString(), 'Transfer from '.($payment->partner?->name ?? 'customer'), DemoPopulator::REF.'BANK-'.($index + 1), (string) $payment->partner?->name, (float) $payment->amount, null];
        }

        $last = $payments->max('date');
        $lines[] = [$last->toDateString(), 'Monthly account maintenance charge', DemoPopulator::REF.'BANK-CHG', '', null, 45.50];
        $lines[] = [$last->toDateString(), 'Cash deposit - reference unknown', DemoPopulator::REF.'BANK-UNK', '', 1200.00, null];
        $lines[] = [$last->toDateString(), 'Electronic transfer levy', DemoPopulator::REF.'BANK-LEVY', '', null, 18.00];

        usort($lines, fn (array $a, array $b): int => strcmp($a[0], $b[0]));

        // The template refuses a file that does not add up, so the closing
        // balance is the opening plus money in minus money out.
        $opening = 85000.00;
        $closing = round($opening + array_sum(array_column($lines, 4)) - array_sum(array_column($lines, 5)), 2);

        $service = app(BankReconciliation::class);
        $rows = $service->templateRows($journal);
        $rows[1][1] = number_format($opening, 2, '.', '');
        $rows[1][3] = number_format($closing, 2, '.', '');
        $rows[2][1] = $lines[0][0];
        $rows[2][3] = $lines[count($lines) - 1][0];

        foreach ($lines as $line) {
            $rows[] = [$line[0], $line[1], $line[2], $line[3], $line[4] === null ? '' : number_format($line[4], 2, '.', ''), $line[5] === null ? '' : number_format($line[5], 2, '.', ''), ''];
        }

        $path = tempnam(sys_get_temp_dir(), 'demo-statement').'.csv';
        $handle = fopen($path, 'w');

        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        fclose($handle);

        try {
            $result = $service->importUpload($journal, $path, 'csv', [], self::STATEMENT);
        } finally {
            @unlink($path);
        }

        $matched = 0;

        foreach (BankStatementLine::withoutGlobalScopes()->where('statement_id', $result['statement']->id)->orderBy('sort')->get() as $line) {
            $payment = $service->suggestions($line)->first(fn (Payment $suggested): bool => $payments->contains('id', $suggested->id));

            if ($payment) {
                $service->matchPayment($line, $payment);
                $matched++;
            }
        }

        return "statement of {$result['imported']} lines imported, {$matched} matched to payments, ".($result['imported'] - $matched).' left to reconcile.';
    }
}
