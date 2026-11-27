<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'shop_name' => is_string($this->input('shop_name')) ? trim($this->input('shop_name')) : $this->input('shop_name'),
            'auto_confirm' => $this->boolean('auto_confirm'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'shop_name' => ['required', 'string', 'max:100'],
            'open_time' => ['required', 'date_format:H:i'],
            'close_time' => ['required', 'date_format:H:i', 'after:open_time'],
            'slot_minutes' => ['required', 'integer', 'min:5', 'max:120'],
            'cancel_cutoff_hours' => ['required', 'integer', 'min:0', 'max:72'],
            'auto_confirm' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'close_time.after' => 'The closing time must be after the opening time.',
            'slot_minutes.min' => 'A booking slot must be at least 5 minutes.',
            'cancel_cutoff_hours.max' => 'The cancellation cut-off cannot exceed 72 hours.',
        ];
    }
}
