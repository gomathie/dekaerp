<?php

namespace Systems365\Invoice\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Systems365\Account\Services\ExpenseRecorder;

/**
 * Shape of an expense sent by the mobile app. Only types and sizes are
 * checked here: whether a journal, account, tax, vendor or currency belongs
 * to the company is ExpenseRecorder's rule, and it is not repeated.
 */
class ExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'date'                 => ['required', 'date_format:Y-m-d'],
            'amount'               => ['required', 'numeric', 'gt:0', 'max:'.ExpenseRecorder::MAX_AMOUNT],
            'currency_id'          => ['required', 'integer'],
            'paid_from_journal_id' => ['required', 'integer'],
            'account_id'           => ['required', 'integer'],
            'tax_id'               => ['nullable', 'integer'],
            'vendor_id'            => ['nullable', 'integer'],
            'reference'            => ['nullable', 'string', 'max:255'],
            'note'                 => ['nullable', 'string', 'max:5000'],
            // The phone sends a photo or a PDF. The real type is read from
            // the content again in ExpenseRecorder::storeReceipt().
            'receipt'              => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,application/pdf', 'max:'.ExpenseRecorder::RECEIPT_MAX_KB],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'date'                 => ['description' => 'Date the money was paid (YYYY-MM-DD).', 'example' => '2026-12-18'],
            'amount'               => ['description' => 'Amount paid, in the chosen currency.', 'example' => 350],
            'currency_id'          => ['description' => 'Currency of the amount. One of form-options currencies.', 'example' => 1],
            'paid_from_journal_id' => ['description' => 'Bank or cash journal the money was paid from. One of form-options journals.', 'example' => 7],
            'account_id'           => ['description' => 'Expense account. One of form-options accounts.', 'example' => 42],
            'tax_id'               => ['description' => 'Purchase tax. One of form-options taxes.', 'example' => null],
            'vendor_id'            => ['description' => 'Vendor contact of the company, or a shared one.', 'example' => null],
            'reference'            => ['description' => 'Receipt or bill reference.', 'example' => 'Receipt 4471'],
            'note'                 => ['description' => 'Free note.', 'example' => 'Fuel for the van'],
            'receipt'              => ['description' => 'Photo (JPEG, PNG) or PDF of the receipt, at most 10 MB.'],
        ];
    }
}
