<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::Admin, UserRole::Staff) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return [
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique(Product::class, 'name')->ignore($product?->id),
            ],
            'price' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'stock_qty' => ['required', 'integer', 'min:0', 'max:100000'],
            'reorder_level' => ['required', 'integer', 'min:0', 'max:10000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'A product with this name already exists in inventory.',
            'stock_qty.min' => 'Stock quantity cannot be negative.',
            'reorder_level.min' => 'Reorder level cannot be negative.',
        ];
    }
}
