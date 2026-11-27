<?php

namespace App\Http\Requests\Admin;

use App\Models\Barber;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class BarberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $breaks = collect($this->input('breaks', []))
            ->filter(fn ($row) => is_array($row) && (
                filled($row['day_of_week'] ?? null)
                || filled($row['start_time'] ?? null)
                || filled($row['end_time'] ?? null)
            ))
            ->values()
            ->all();

        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'email' => is_string($this->input('email')) ? strtolower(trim($this->input('email'))) : $this->input('email'),
            'phone' => Phone::normalize($this->input('phone')),
            'specialty' => is_string($this->input('specialty')) ? trim($this->input('specialty')) : $this->input('specialty'),
            'is_active' => $this->boolean('is_active'),
            'breaks' => $breaks,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Barber|null $barber */
        $barber = $this->route('barber');
        $userId = $barber?->user_id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class, 'email')->ignore($userId),
            ],
            'phone' => [
                'nullable',
                'string',
                'regex:/^09[0-9]{9}$/',
                Rule::unique(User::class, 'phone')->ignore($userId),
            ],
            'password' => [
                $barber ? 'nullable' : 'required',
                'confirmed',
                Password::defaults(),
            ],
            'specialty' => ['nullable', 'string', 'max:255'],
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['required', 'boolean'],

            'schedules' => ['required', 'array'],
            'schedules.*.enabled' => ['nullable', 'boolean'],
            'schedules.*.start_time' => ['nullable', 'date_format:H:i'],
            'schedules.*.end_time' => ['nullable', 'date_format:H:i'],

            'breaks' => ['nullable', 'array'],
            'breaks.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'breaks.*.start_time' => ['required', 'date_format:H:i'],
            'breaks.*.end_time' => ['required', 'date_format:H:i'],
        ];
    }

    protected function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $schedules = $this->input('schedules', []);
            $workingDays = [];

            foreach (range(0, 6) as $day) {
                $row = $schedules[$day] ?? null;

                if (! is_array($row) || ! filter_var($row['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                    continue;
                }

                $start = $row['start_time'] ?? null;
                $end = $row['end_time'] ?? null;

                if (! $start || ! $end) {
                    $validator->errors()->add(
                        "schedules.$day.start_time",
                        'Set both a start and end time for each working day.',
                    );

                    continue;
                }

                if ($start >= $end) {
                    $validator->errors()->add(
                        "schedules.$day.end_time",
                        'The end time must be after the start time.',
                    );

                    continue;
                }

                $workingDays[$day] = ['start' => $start, 'end' => $end];
            }

            if ($workingDays === []) {
                $validator->errors()->add('schedules', 'Choose at least one working day.');
            }

            $breaksByDay = [];

            foreach ($this->input('breaks', []) as $index => $break) {
                $day = (int) ($break['day_of_week'] ?? -1);
                $start = $break['start_time'] ?? null;
                $end = $break['end_time'] ?? null;

                if (! $start || ! $end) {
                    continue;
                }

                if ($start >= $end) {
                    $validator->errors()->add(
                        "breaks.$index.end_time",
                        'The break end time must be after the start time.',
                    );

                    continue;
                }

                if (! isset($workingDays[$day])) {
                    $validator->errors()->add(
                        "breaks.$index.day_of_week",
                        'A break must fall on one of the barber\'s working days.',
                    );

                    continue;
                }

                if ($start < $workingDays[$day]['start'] || $end > $workingDays[$day]['end']) {
                    $validator->errors()->add(
                        "breaks.$index.start_time",
                        'The break must fall inside the shift for that day.',
                    );

                    continue;
                }

                foreach ($breaksByDay[$day] ?? [] as $other) {
                    if ($start < $other['end'] && $end > $other['start']) {
                        $validator->errors()->add(
                            "breaks.$index.start_time",
                            'Breaks on the same day cannot overlap.',
                        );

                        continue 2;
                    }
                }

                $breaksByDay[$day][] = ['start' => $start, 'end' => $end];
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid Philippine mobile number, for example 0917 123 4567.',
            'phone.unique' => 'That mobile number is already in use.',
            'email.unique' => 'That email address is already in use.',
            'schedules.required' => 'Set the barber\'s weekly schedule.',
        ];
    }
}
