<?php

namespace App\Http\Requests\Admin;

use App\Services\ReportService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['nullable', 'string', Rule::in(array_keys(ReportService::TYPES))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /**
     * @return array{type: string, from: Carbon, to: Carbon}
     */
    public function filters(): array
    {
        $type = $this->validated('type') ?? 'sales';
        $to = $this->validated('to')
            ? Carbon::createFromFormat('Y-m-d', $this->validated('to'))->startOfDay()
            : today();
        $from = $this->validated('from')
            ? Carbon::createFromFormat('Y-m-d', $this->validated('from'))->startOfDay()
            : $to->copy()->subDays(4);

        return [
            'type' => $type,
            'from' => $from,
            'to' => $to,
        ];
    }
}
