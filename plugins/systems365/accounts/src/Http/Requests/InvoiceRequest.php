<?php

namespace Systems365\Account\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Systems365\Account\Models\PaymentMethodLine;
use Systems365\Account\Models\Product;
use Systems365\Security\Models\User;
use Systems365\Support\Filament\CompanyMembers;
use Systems365\Support\Rules\PermittedCurrency;

class InvoiceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');
        $requiredRule = $isUpdate ? ['sometimes', 'required'] : ['required'];

        $rules = [
            'partner_id'                       => [...$requiredRule, 'integer', 'exists:partners_partners,id'],
            'currency_id'                      => [...$requiredRule, 'integer', 'exists:currencies,id', PermittedCurrency::forRequest()],
            'journal_id'                       => [...$requiredRule, 'integer', 'exists:accounts_journals,id'],
            'invoice_date'                     => [...$requiredRule, 'date'],
            'invoice_date_due'                 => ['nullable', 'date', 'prohibited_if:invoice_payment_term_id,*'],
            'invoice_payment_term_id'          => ['nullable', 'integer', 'exists:accounts_payment_terms,id', 'prohibited_if:invoice_date_due,*'],
            'fiscal_position_id'               => ['nullable', 'integer', 'exists:accounts_fiscal_positions,id'],
            // A member of the company the request works in, never another
            // client's user: `exists:users` alone accepted any id (2026-11-20).
            'invoice_user_id'                  => ['nullable', 'integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! CompanyMembers::scope(User::query())->whereKey($value)->exists()) {
                    $fail(__('validation.exists', ['attribute' => $attribute]));
                }
            }],
            'partner_bank_id'                  => ['nullable', 'integer', 'exists:partners_bank_accounts,id'],
            'invoice_incoterm_id'              => ['nullable', 'integer', 'exists:accounts_incoterms,id'],
            'invoice_cash_rounding_id'         => ['nullable', 'integer', 'exists:accounts_cash_roundings,id'],
            // The document's company's lines only: `exists` alone accepted
            // another client's payment method (2026-11-22, see forCompany()).
            'preferred_payment_method_line_id' => ['nullable', 'integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! PaymentMethodLine::query()->forCompany($this->input('company_id'))->whereKey($value)->exists()) {
                    $fail(__('validation.exists', ['attribute' => $attribute]));
                }
            }],
            'reference'                        => ['nullable', 'string', 'max:255'],
            'payment_reference'                => ['nullable', 'string', 'max:255'],
            'narration'                        => ['nullable', 'string'],
            'incoterm_location'                => ['nullable', 'string', 'max:255'],
            'delivery_date'                    => ['nullable', 'date'],
            'invoice_lines'                    => [...$requiredRule, 'array', 'min:1'],
            'invoice_lines.*.product_id'       => ['required', 'integer', 'exists:products_products,id'],
            'invoice_lines.*.quantity'         => ['required', 'numeric', 'min:0.0001'],
            'invoice_lines.*.uom_id'           => ['required', 'integer', 'exists:unit_of_measures,id'],
            // Plan 09 PL-7: omitted means the customer's list or product price.
            // A sent price, including 0, is kept (PL-D3).
            'invoice_lines.*.price_unit'       => ['nullable', 'numeric'],
            'invoice_lines.*.discount'         => ['nullable', 'numeric', 'min:0', 'max:100'],
            'invoice_lines.*.taxes'            => ['nullable', 'array'],
            'invoice_lines.*.taxes.*'          => ['integer', 'exists:accounts_taxes,id'],
            'invoice_lines.*.id'               => ['nullable', 'integer', 'exists:accounts_account_move_lines,id'],
        ];

        return $rules;
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');
            $hasDueDate = $this->has('invoice_date_due');
            $hasPaymentTerm = $this->has('invoice_payment_term_id');

            $shouldCheck = ! $isUpdate || $hasDueDate || $hasPaymentTerm;

            if ($shouldCheck && ! $this->input('invoice_date_due') && ! $this->input('invoice_payment_term_id')) {
                $validator->errors()->add(
                    'invoice_date_due',
                    'Either invoice due date or payment term must be provided.'
                );
                $validator->errors()->add(
                    'invoice_payment_term_id',
                    'Either invoice due date or payment term must be provided.'
                );
            }

            $invoiceLines = $this->input('invoice_lines', []);
            $productIds = collect($invoiceLines)->pluck('product_id')->filter()->unique();

            if ($productIds->isNotEmpty()) {
                $configurableProducts = Product::whereIn('id', $productIds)
                    ->where('is_configurable', true)
                    ->get(['id', 'name'])
                    ->keyBy('id');

                if ($configurableProducts->isNotEmpty()) {
                    foreach ($invoiceLines as $index => $line) {
                        if (isset($line['product_id']) && isset($configurableProducts[$line['product_id']])) {
                            $product = $configurableProducts[$line['product_id']];

                            $validator->errors()->add(
                                "invoice_lines.{$index}.product_id",
                                "The product '{$product->name}' is configurable and cannot be used in invoices. Please select a product variant instead."
                            );
                        }
                    }
                }
            }
        });
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'invoice_date_due.prohibited_if'        => 'The invoice due date cannot be provided when payment term is specified.',
            'invoice_payment_term_id.prohibited_if' => 'The payment term cannot be provided when invoice due date is specified.',
        ];
    }

    /**
     * Get body parameters for API documentation.
     *
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'partner_id' => [
                'description' => 'The customer/partner ID.',
                'example'     => 1,
            ],
            'currency_id' => [
                'description' => 'The currency ID.',
                'example'     => 1,
            ],
            'journal_id' => [
                'description' => 'The journal ID for invoices.',
                'example'     => 1,
            ],
            'invoice_date' => [
                'description' => 'The invoice date.',
                'example'     => '2026-02-16',
            ],
            'invoice_date_due' => [
                'description' => 'The invoice due date. Cannot be provided if invoice_payment_term_id is specified.',
                'example'     => '2026-03-16',
            ],
            'invoice_payment_term_id' => [
                'description' => 'The payment term ID. Cannot be provided if invoice_date_due is specified.',
                'example'     => 1,
            ],
            'fiscal_position_id' => [
                'description' => 'The fiscal position ID.',
                'example'     => 1,
            ],
            'invoice_user_id' => [
                'description' => 'The salesperson/user ID.',
                'example'     => 1,
            ],
            'partner_bank_id' => [
                'description' => 'The recipient bank account ID.',
                'example'     => 1,
            ],
            'invoice_incoterm_id' => [
                'description' => 'The incoterm ID.',
                'example'     => 1,
            ],
            'invoice_cash_rounding_id' => [
                'description' => 'The cash rounding ID.',
                'example'     => 1,
            ],
            'preferred_payment_method_line_id' => [
                'description' => 'The preferred payment method line ID.',
                'example'     => 1,
            ],
            'reference' => [
                'description' => 'The customer reference.',
                'example'     => 'INV-2026-001',
            ],
            'payment_reference' => [
                'description' => 'The payment reference.',
                'example'     => 'PAY-001',
            ],
            'narration' => [
                'description' => 'Terms and conditions / Internal notes.',
                'example'     => 'Additional information',
            ],
            'incoterm_location' => [
                'description' => 'The incoterm location.',
                'example'     => 'New York',
            ],
            'delivery_date' => [
                'description' => 'The delivery date.',
                'example'     => '2026-02-20',
            ],
            'invoice_lines' => [
                'description' => 'Array of invoice line items with product details, quantities, prices, and taxes. price_unit is optional: omit it to use the customer price list or the product price. A sent price, including 0, is kept. The response includes read-only price_list_id.',
                'example'     => [
                    [
                        'product_id'  => 1,
                        'quantity'    => 2,
                        'uom_id'      => 1,
                        'price_unit'  => 100.00,
                        'discount'    => 10,
                        'taxes'       => [1, 2],
                    ],
                ],
            ],
        ];
    }
}
