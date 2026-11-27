<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'service_id' => [
                'required',
                'integer',
                Rule::exists('services', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'barber_id' => [
                'nullable',
                'integer',
                Rule::exists('barbers', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'date' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
