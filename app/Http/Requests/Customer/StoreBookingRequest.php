<?php

namespace App\Http\Requests\Customer;

use App\Services\AvailabilityService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isCustomer() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('notes'))) {
            $this->merge(['notes' => trim($this->input('notes')) ?: null]);
        }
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
            'appointment_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
                'before_or_equal:'.today()->addDays(AvailabilityService::HORIZON_DAYS - 1)->toDateString(),
            ],
            'start_time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'service_id.exists' => 'That service is not available for booking.',
            'barber_id.exists' => 'That barber is not taking bookings.',
            'appointment_date.after_or_equal' => 'Choose a date from today onward.',
            'appointment_date.before_or_equal' => 'Bookings open only '.AvailabilityService::HORIZON_DAYS.' days ahead.',
            'start_time.date_format' => 'Choose a time from the available slots.',
        ];
    }
}
