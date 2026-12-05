<?php

namespace Systems365\Accounting\Exceptions;

use RuntimeException;

/**
 * Why a bank statement line could not be imported, matched or booked
 * (accounting plan A3). One constructor per reason so tests pin the message.
 */
class CannotReconcile extends RuntimeException
{
    public static function notAllowed(): self
    {
        return new self(__('accounting::bank-reconciliation.errors.not-allowed'));
    }

    public static function notABankJournal(): self
    {
        return new self(__('accounting::bank-reconciliation.errors.not-a-bank-journal'));
    }

    public static function foreignCurrency(): self
    {
        return new self(__('accounting::bank-reconciliation.errors.foreign-currency'));
    }

    public static function missingBankAccount(): self
    {
        return new self(__('accounting::bank-reconciliation.errors.missing-bank-account'));
    }

    public static function emptyFile(): self
    {
        return new self(__('accounting::bank-reconciliation.errors.empty-file'));
    }

    public static function tooManyRows(int $max): self
    {
        return new self(__('accounting::bank-reconciliation.errors.too-many-rows', ['max' => $max]));
    }

    public static function badRow(int $row, string $field): self
    {
        return new self(__('accounting::bank-reconciliation.errors.bad-row', ['row' => $row, 'field' => $field]));
    }

    public static function alreadyReconciled(): self
    {
        return new self(__('accounting::bank-reconciliation.errors.already-reconciled'));
    }

    public static function paymentDoesNotMatch(): self
    {
        return new self(__('accounting::bank-reconciliation.errors.payment-does-not-match'));
    }

    public static function expenseDoesNotMatch(): self
    {
        return new self(__('accounting::bank-reconciliation.errors.expense-does-not-match'));
    }

    public static function accountNotAllowed(): self
    {
        return new self(__('accounting::bank-reconciliation.errors.account-not-allowed'));
    }

    /*
     * The DEKA statement file (plan #9 R-4, 2026-11-25).
     */

    public static function notTemplate(): self
    {
        return new self(__('accounting::bank-reconciliation.errors.not-template'));
    }

    public static function templateValue(int $row, string $field): self
    {
        return new self(__('accounting::bank-reconciliation.errors.template-value', ['row' => $row, 'field' => $field]));
    }

    public static function templateDate(int $row): self
    {
        return new self(__('accounting::bank-reconciliation.errors.template-date', ['row' => $row]));
    }

    public static function templateRequired(int $row): self
    {
        return new self(__('accounting::bank-reconciliation.errors.template-required', ['row' => $row]));
    }

    public static function templateBoth(int $row): self
    {
        return new self(__('accounting::bank-reconciliation.errors.template-both', ['row' => $row]));
    }

    public static function templateFormula(int $row, string $column): self
    {
        return new self(__('accounting::bank-reconciliation.errors.template-formula', ['row' => $row, 'column' => $column]));
    }

    public static function templateCurrency(string $file, string $journal): self
    {
        return new self(__('accounting::bank-reconciliation.errors.template-currency', ['file' => $file, 'journal' => $journal]));
    }

    public static function templateUnbalanced(float $opening, float $in, float $out, float $computed, float $closing): self
    {
        $format = fn (float $value): string => number_format($value, 2, '.', '');

        return new self(__('accounting::bank-reconciliation.errors.template-unbalanced', [
            'opening'    => $format($opening),
            'in'         => $format($in),
            'out'        => $format($out),
            'computed'   => $format($computed),
            'closing'    => $format($closing),
            'difference' => $format(round($closing - $computed, 2)),
        ]));
    }

    public static function nothingNew(): self
    {
        return new self(__('accounting::bank-reconciliation.errors.nothing-new'));
    }
}
