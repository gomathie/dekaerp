<?php

namespace Systems365\Accounting\Services;

use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Systems365\Account\Models\Journal;
use Systems365\Accounting\Exceptions\CannotReconcile;
use Systems365\Partner\Services\ContactImporter;
use Throwable;

/**
 * The DEKA statement file (user-approved layout, 2026-11-25): one template
 * for every cash, bank and Mobile Money journal, so a statement needs no
 * column mapping.
 *
 *   Account,<name>
 *   Opening balance,<n>,Closing balance,<n>,Currency,<code>
 *   Statement from,YYYY-MM-DD,to,YYYY-MM-DD
 *   Date,Description,Reference,Partner,Money in,Money out,Balance
 *   one row per transaction
 *
 * The labels are machine input on the way back in, so they are English in
 * every language (as the contacts template's headings are): a template
 * downloaded in French must import in English. The import dialog explains
 * them in the user's language.
 *
 * This class only reads and writes the layout. Who may import into which
 * journal is decided in BankReconciliation, which calls it.
 */
class StatementTemplate
{
    public const HEADER = ['Date', 'Description', 'Reference', 'Partner', 'Money in', 'Money out', 'Balance'];

    /** How far down the header row may be, so a blank line or two does not matter. */
    protected const HEADER_SEARCH_ROWS = 10;

    /**
     * The template's first four lines for a journal, its name and currency
     * filled in.
     *
     * @return list<list<string>>
     */
    public function rows(Journal $journal, string $currency): array
    {
        return [
            ['Account', $this->safeText((string) $journal->name)],
            ['Opening balance', '', 'Closing balance', '', 'Currency', $this->safeText($currency)],
            ['Statement from', '', 'to', ''],
            self::HEADER,
        ];
    }

    /**
     * Whether these rows are in the DEKA layout: "Account" first and the
     * header row near the top. Anything else goes through the remembered
     * column mapping instead.
     *
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function matches(array $rows): bool
    {
        $first = array_values($rows)[0] ?? [];

        return $this->label($first[0] ?? null) === 'account' && $this->headerIndex($rows) !== null;
    }

    /**
     * Read a file in the DEKA layout. Refuses, with the line number, rather
     * than importing part of a statement: its opening and closing balances
     * only mean something for the whole file.
     *
     * @param  array<int, array<int, mixed>>  $rows
     * @return array{opening: float, closing: float, currency: string, from: ?Carbon, to: ?Carbon, lines: list<array{date: Carbon, amount: float, payment_reference: string, partner_name: ?string, reference: ?string}>}
     */
    public function parse(array $rows, string $journalCurrency): array
    {
        $rows = array_values($rows);
        $headerIndex = $this->headerIndex($rows);

        if ($headerIndex === null) {
            throw CannotReconcile::notTemplate();
        }

        $meta = [];

        foreach (array_slice($rows, 0, $headerIndex) as $number => $cells) {
            $meta[$this->label($cells[0] ?? null)] = ['cells' => array_values($cells), 'row' => $number + 1];
        }

        $balances = $meta['opening balance'] ?? null;

        if ($balances === null) {
            throw CannotReconcile::templateValue(2, __('accounting::bank-reconciliation.fields.opening-balance'));
        }

        $opening = $this->amount($balances['cells'][1] ?? null, $balances['row'], __('accounting::bank-reconciliation.fields.opening-balance'), required: true);
        $closing = $this->amount($balances['cells'][3] ?? null, $balances['row'], __('accounting::bank-reconciliation.fields.closing-balance'), required: true);

        // A statement in another currency would be booked as if it were in
        // the account's: refused, never converted.
        $currency = mb_strtoupper(trim((string) ($balances['cells'][5] ?? '')));

        if ($currency !== mb_strtoupper($journalCurrency)) {
            throw CannotReconcile::templateCurrency($currency === '' ? '—' : $currency, $journalCurrency);
        }

        $period = $meta['statement from'] ?? null;
        $from = $period ? $this->date($period['cells'][1] ?? null, $period['row'], required: false) : null;
        $to = $period ? $this->date($period['cells'][3] ?? null, $period['row'], required: false) : null;

        $lines = [];
        $moneyIn = 0.0;
        $moneyOut = 0.0;

        foreach (array_slice($rows, $headerIndex + 1, null, true) as $index => $cells) {
            $row = $index + 1;
            $cells = array_values($cells);

            if (trim(implode('', array_map(fn ($cell): string => (string) $cell, $cells))) === '') {
                continue;
            }

            if (count($lines) >= BankReconciliation::MAX_ROWS) {
                throw CannotReconcile::tooManyRows(BankReconciliation::MAX_ROWS);
            }

            $text = [
                'Description' => trim((string) ($cells[1] ?? '')),
                'Reference'   => trim((string) ($cells[2] ?? '')),
                'Partner'     => trim((string) ($cells[3] ?? '')),
            ];

            // The contacts importer's rule, so the two imports cannot drift:
            // a cell a spreadsheet would run as a formula is refused.
            if (($column = ContactImporter::formulaColumnIn($text)) !== null) {
                throw CannotReconcile::templateFormula($row, $column);
            }

            $date = $this->date($cells[0] ?? null, $row, required: true);
            $in = $this->amount($cells[4] ?? null, $row, 'Money in');
            $out = $this->amount($cells[5] ?? null, $row, 'Money out');
            $this->amount($cells[6] ?? null, $row, 'Balance');

            if ($text['Description'] === '' || (($in ?? 0.0) == 0.0 && ($out ?? 0.0) == 0.0)) {
                throw CannotReconcile::templateRequired($row);
            }

            if (($in ?? 0.0) != 0.0 && ($out ?? 0.0) != 0.0) {
                throw CannotReconcile::templateBoth($row);
            }

            if (($in ?? 0.0) < 0 || ($out ?? 0.0) < 0) {
                throw CannotReconcile::templateValue($row, ($in ?? 0.0) < 0 ? 'Money in' : 'Money out');
            }

            $moneyIn += (float) $in;
            $moneyOut += (float) $out;

            $lines[] = [
                'date'              => $date,
                'amount'            => round((float) $in - (float) $out, 4),
                'payment_reference' => mb_substr($text['Description'], 0, 255),
                'partner_name'      => $text['Partner'] !== '' ? mb_substr($text['Partner'], 0, 255) : null,
                'reference'         => $text['Reference'] !== '' ? mb_substr($text['Reference'], 0, 255) : null,
            ];
        }

        if ($lines === []) {
            throw CannotReconcile::emptyFile();
        }

        // The file must add up on its own; a missing or extra line would
        // otherwise show up later as a difference nobody can explain.
        $computed = round($opening + $moneyIn - $moneyOut, 2);

        if (abs($computed - round($closing, 2)) >= 0.005) {
            throw CannotReconcile::templateUnbalanced($opening, $moneyIn, $moneyOut, $computed, $closing);
        }

        return [
            'opening'  => round($opening, 4),
            'closing'  => round($closing, 4),
            'currency' => $currency,
            'from'     => $from,
            'to'       => $to,
            'lines'    => $lines,
        ];
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    protected function headerIndex(array $rows): ?int
    {
        $expected = array_map('mb_strtolower', self::HEADER);

        foreach (array_slice(array_values($rows), 0, self::HEADER_SEARCH_ROWS) as $index => $cells) {
            $labels = array_map(fn ($cell): string => $this->label($cell), array_slice(array_values($cells), 0, count($expected)));

            if ($labels === $expected) {
                return $index;
            }
        }

        return null;
    }

    protected function label(mixed $cell): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $cell) ?? '', " \t\n\r\0\x0B\xEF\xBB\xBF:"));
    }

    /**
     * Amounts with a dot and no currency sign ("1250.50"). Excel hands over
     * numbers already; text is read strictly, so "1,250" is refused rather
     * than guessed.
     */
    protected function amount(mixed $cell, int $row, string $field, bool $required = false): ?float
    {
        if (is_int($cell) || is_float($cell)) {
            return (float) $cell;
        }

        $value = trim((string) $cell);

        if ($value === '') {
            if ($required) {
                throw CannotReconcile::templateValue($row, $field);
            }

            return null;
        }

        if (! preg_match('/^-?\d+(\.\d+)?$/', $value)) {
            throw CannotReconcile::templateValue($row, $field);
        }

        return (float) $value;
    }

    /**
     * YYYY-MM-DD, or a date Excel stored as a number when the cell was
     * formatted as a date.
     */
    protected function date(mixed $cell, int $row, bool $required): ?Carbon
    {
        if (is_int($cell) || is_float($cell)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject($cell))->startOfDay();
            } catch (Throwable) {
                throw CannotReconcile::templateDate($row);
            }
        }

        $value = trim((string) $cell);

        if ($value === '') {
            if ($required) {
                throw CannotReconcile::templateRequired($row);
            }

            return null;
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value);
        } catch (Throwable) {
            $date = false;
        }

        if (! $date || $date->format('Y-m-d') !== $value) {
            throw CannotReconcile::templateDate($row);
        }

        return $date;
    }

    /**
     * Text written into the downloaded file: a journal name a spreadsheet
     * would run as a formula is prefixed with an apostrophe, so opening the
     * template never executes it.
     */
    protected function safeText(string $value): string
    {
        foreach (ContactImporter::FORMULA_TRIGGERS as $trigger) {
            if (str_starts_with($value, $trigger)) {
                return "'".$value;
            }
        }

        return $value;
    }
}
