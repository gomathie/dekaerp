<?php

namespace Systems365\Product\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Systems365\Product\Enums\ProductType;
use Systems365\Product\Models\Product;

class ProductRequest extends FormRequest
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

        return [
            'type'                 => [...$requiredRule, 'string', Rule::enum(ProductType::class)],
            'name'                 => [...$requiredRule, 'string', 'max:255'],
            'service_tracking'     => ['nullable', 'string', 'max:255'],
            'reference'            => ['nullable', 'string', 'max:255'],
            'barcode'              => ['nullable', 'string', 'max:255'],
            'price'                => [...$requiredRule, 'numeric', 'min:0'],
            'cost'                 => ['nullable', 'numeric', 'min:0'],
            'volume'               => ['nullable', 'numeric', 'min:0', 'max:99999999999'],
            'weight'               => ['nullable', 'numeric', 'min:0', 'max:99999999999'],
            'description'          => ['nullable', 'string'],
            'description_purchase' => ['nullable', 'string'],
            'description_sale'     => ['nullable', 'string'],
            'enable_sales'         => ['nullable', 'boolean'],
            'enable_purchase'      => ['nullable', 'boolean'],
            'is_favorite'          => ['nullable', 'boolean'],
            'images'               => ['nullable', 'array'],
            'images.*'             => ['nullable', 'string'],
            // UF-043d (upstream #1772): both columns are required in the
            // database; a missing or unknown unit answered 500.
            'uom_id'               => [...$requiredRule, 'integer', 'exists:unit_of_measures,id'],
            'uom_po_id'            => [...$requiredRule, 'integer', 'exists:unit_of_measures,id'],
            // UF-043d (upstream #1769): categories and tags belong to a
            // company; a bare exists rule let an API client attach another
            // client's category or tags to its product.
            'category_id'          => [...$requiredRule, 'integer', $this->ownOrSharedRule('products_categories')],
            'company_id'           => ['nullable', 'integer'],
            'tags'                 => ['nullable', 'array'],
            'tags.*'               => ['integer', $this->ownOrSharedRule('products_tags')],
        ];
    }

    /**
     * A row of the product's company, or a shared one (no company).
     */
    protected function ownOrSharedRule(string $table): Exists
    {
        $companyId = $this->targetCompanyId();

        return Rule::exists($table, 'id')->where(function ($query) use ($companyId): void {
            $query->whereNull('company_id');

            if ($companyId !== null) {
                $query->orWhere('company_id', $companyId);
            }
        });
    }

    /**
     * The company the product is or will be in: the stored product's on
     * update (never the body's alone), else the body's, else the session's.
     */
    protected function targetCompanyId(): ?int
    {
        $productId = $this->route('variant') ?? $this->route('product');

        if ($productId !== null && ($this->isMethod('PUT') || $this->isMethod('PATCH'))) {
            $stored = Product::withoutGlobalScopes()->whereKey($productId)->value('company_id');

            if ($stored !== null) {
                return (int) $stored;
            }
        }

        $companyId = $this->input('company_id') ?? current_company_id();

        return $companyId !== null ? (int) $companyId : null;
    }

    /**
     * Get body parameters for API documentation.
     *
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'type' => [
                'description' => 'Product type: goods, service, consu (consumable).',
                'example'     => 'goods',
            ],
            'name' => [
                'description' => 'Product name (max 255 characters).',
                'example'     => 'Laptop Computer',
            ],
            'reference' => [
                'description' => 'Internal reference code (max 255 characters).',
                'example'     => 'PROD-001',
            ],
            'barcode' => [
                'description' => 'Product barcode (max 255 characters).',
                'example'     => '1234567890',
            ],
            'price' => [
                'description' => 'Sales price (minimum 0).',
                'example'     => 999.99,
            ],
            'cost' => [
                'description' => 'Product cost (minimum 0).',
                'example'     => 750.00,
            ],
            'weight' => [
                'description' => 'Product weight (min 0, max 99999999999).',
                'example'     => 2.5,
            ],
            'volume' => [
                'description' => 'Product volume (min 0, max 99999999999).',
                'example'     => 0.5,
            ],
            'description' => [
                'description' => 'Product description.',
                'example'     => 'High-performance laptop with latest specifications.',
            ],
            'description_purchase' => [
                'description' => 'Purchase description.',
                'example'     => 'Enterprise laptop for business use.',
            ],
            'description_sale' => [
                'description' => 'Sales description.',
                'example'     => 'Perfect for professionals and power users.',
            ],
            'enable_sales' => [
                'description' => 'Whether this product can be sold.',
                'example'     => true,
            ],
            'enable_purchase' => [
                'description' => 'Whether this product can be purchased.',
                'example'     => true,
            ],
            'is_favorite' => [
                'description' => 'Mark this product as favorite.',
                'example'     => false,
            ],
            'is_configurable' => [
                'description' => 'Whether this product has variants/configurations.',
                'example'     => false,
            ],
            'images' => [
                'description' => 'Array of product image URLs or paths.',
                'example'     => ['image1.jpg', 'image2.jpg'],
            ],
            'category_id' => [
                'description' => 'Product category ID.',
                'example'     => 1,
            ],
            'company_id' => [
                'description' => 'Company ID this product belongs to.',
                'example'     => 1,
            ],
            'uom_id' => [
                'description' => 'Unit of measure ID.',
                'example'     => 1,
            ],
            'uom_po_id' => [
                'description' => 'Purchase unit of measure ID.',
                'example'     => 1,
            ],
            'tags' => [
                'description' => 'Array of tag IDs to associate with this product.',
                'example'     => [1, 2, 3],
            ],
        ];
    }
}
