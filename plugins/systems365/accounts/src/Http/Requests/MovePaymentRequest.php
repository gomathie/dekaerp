<?php

namespace Systems365\Account\Http\Requests;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\PaymentMethodLine;
use Systems365\Account\Services\QuickPayment;
use Systems365\Support\Rules\PermittedCurrency;

class MovePaymentRequest extends FormRequest
{
    /**
     * Recording money needs its own permission on every path (user,
     * 2026-11-26). The four `pay` endpoints asked only for edit rights, so a
     * clerk refused by the screen could still pay through the API.
     */
    public function authorize(): bool
    {
        return QuickPayment::mayRecordPayment();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // The document's own company only, as for a reversal (UF-035): a bare
        // `exists` let a payment be booked in another client's journal.
        $companyId = (int) Move::withoutGlobalScopes()->whereKey((int) $this->route('id'))->value('company_id');

        return [
            'journal_id'             => ['sometimes', 'required', 'integer', Rule::exists('accounts_journals', 'id')->where('company_id', $companyId)],
            'payment_method_line_id' => ['sometimes', 'required', 'integer', $this->methodLineOf($companyId)],
            'partner_bank_id'        => ['nullable', 'integer', 'exists:partners_bank_accounts,id'],
            'currency_id'            => ['sometimes', 'required', 'integer', 'exists:currencies,id', PermittedCurrency::forRequest()],
            'payment_date'           => ['sometimes', 'required', 'date'],
            'communication'          => ['sometimes', 'required', 'string', 'max:255'],
            'installments_mode'      => ['nullable', 'string', 'in:full,overdue,before_date,next'],
            'amount'                 => ['sometimes', 'required', 'numeric', 'min:0.0001'],
        ];
    }

    /**
     * A method line has no company of its own; its journal's is its company.
     */
    protected function methodLineOf(int $companyId): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($companyId): void {
            if (! $companyId || ! PaymentMethodLine::query()->forCompany($companyId)->whereKey((int) $value)->exists()) {
                $fail('validation.exists')->translate();
            }
        };
    }

    /**
     * Get body parameters for API documentation.
     *
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'journal_id' => [
                'description' => 'Payment journal ID. If omitted, the first available journal is used.',
                'example'     => 1,
            ],
            'payment_method_line_id' => [
                'description' => 'Payment method line ID for selected journal. If omitted, default method is auto-detected.',
                'example'     => 1,
            ],
            'partner_bank_id' => [
                'description' => 'Partner bank account ID when required by payment method.',
                'example'     => 3,
            ],
            'currency_id' => [
                'description' => 'Payment currency ID. If omitted, journal currency or document currency is used.',
                'example'     => 1,
            ],
            'payment_date' => [
                'description' => 'Payment date.',
                'example'     => '2026-02-17',
            ],
            'communication' => [
                'description' => 'Payment reference/communication.',
                'example'     => 'INV/2026/0001',
            ],
            'installments_mode' => [
                'description' => 'Installment mode.',
                'example'     => 'full',
            ],
            'amount' => [
                'description' => 'Payment amount.',
                'example'     => 250.75,
            ],
        ];
    }
}
