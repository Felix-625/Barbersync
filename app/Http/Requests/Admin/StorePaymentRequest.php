<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Payment::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $discount = $this->input('discount');
        if ($discount === null || $discount === '') {
            $discount = 0;
        }

        $this->merge([
            'discount' => is_numeric($discount) ? (float) $discount : $discount,
            'reference_no' => is_string($this->input('reference_no')) ? trim($this->input('reference_no')) : null,
            'extra_services' => is_array($this->input('extra_services')) ? array_filter($this->input('extra_services')) : [],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'appointment_id' => ['required', 'integer', 'exists:appointments,id'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'discount' => ['required', 'numeric', 'min:0'],
            'reference_no' => [
                Rule::requiredIf(fn () => $this->input('method') === PaymentMethod::Gcash->value),
                'nullable',
                'string',
                'max:100',
            ],
            'extra_services' => ['nullable', 'array'],
            'extra_services.*' => ['integer', Rule::exists('services', 'id')->where('is_active', true)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'appointment_id.required' => 'An in-progress appointment must be selected.',
            'appointment_id.exists' => 'The selected appointment was not found.',
            'method.required' => 'Please select a payment method.',
            'reference_no.required' => 'A reference number is required for GCash transactions.',
            'discount.min' => 'Discount cannot be negative.',
        ];
    }
}
