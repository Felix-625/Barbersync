<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Barber;
use App\Models\User;
use App\Support\Time;
use Illuminate\Support\Facades\DB;

class BarberManager
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Create the barber account, profile, weekly schedule and breaks.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Barber
    {
        return DB::transaction(function () use ($data): Barber {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'role' => UserRole::Barber,
                'is_active' => (bool) ($data['is_active'] ?? true),
                'email_verified_at' => now(),
            ]);

            $barber = $user->barber()->create([
                'specialty' => $data['specialty'] ?? null,
                'commission_rate' => $data['commission_rate'],
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->syncSchedules($barber, $data['schedules'] ?? []);
            $this->syncBreaks($barber, $data['breaks'] ?? []);

            $this->audit->log('barber.created', [
                'barber_id' => $barber->id,
                'user_id' => $user->id,
                'name' => $user->name,
                'commission_rate' => $barber->commission_rate,
            ]);

            return $barber->load('user', 'schedules', 'breaks');
        });
    }

    /**
     * Update the account, profile and sync the weekly schedule and breaks.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Barber $barber, array $data): Barber
    {
        return DB::transaction(function () use ($barber, $data): Barber {
            $user = $barber->user;
            $isActive = (bool) ($data['is_active'] ?? false);

            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'is_active' => $isActive,
            ]);

            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }

            $user->save();

            $barber->update([
                'specialty' => $data['specialty'] ?? null,
                'commission_rate' => $data['commission_rate'],
                'is_active' => $isActive,
            ]);

            $this->syncSchedules($barber, $data['schedules'] ?? []);
            $this->syncBreaks($barber, $data['breaks'] ?? []);

            $this->audit->log('barber.updated', [
                'barber_id' => $barber->id,
                'user_id' => $user->id,
                'name' => $user->name,
                'commission_rate' => $barber->commission_rate,
                'is_active' => $barber->is_active,
            ]);

            return $barber->load('user', 'schedules', 'breaks');
        });
    }

    /**
     * Deactivate or reactivate a barber without removing any history.
     */
    public function toggle(Barber $barber): Barber
    {
        return DB::transaction(function () use ($barber): Barber {
            $barber->update(['is_active' => ! $barber->is_active]);
            $barber->user()->update(['is_active' => $barber->is_active]);

            $this->audit->log('barber.toggled', [
                'barber_id' => $barber->id,
                'user_id' => $barber->user_id,
                'is_active' => $barber->is_active,
            ]);

            return $barber;
        });
    }

    /**
     * @param  array<int|string, array<string, mixed>>  $rows
     */
    private function syncSchedules(Barber $barber, array $rows): void
    {
        $barber->schedules()->delete();

        foreach ($rows as $day => $row) {
            if (! filter_var($row['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                continue;
            }

            $barber->schedules()->create([
                'day_of_week' => (int) $day,
                'start_time' => Time::fromMinutes(Time::toMinutes($row['start_time'] ?? null)),
                'end_time' => Time::fromMinutes(Time::toMinutes($row['end_time'] ?? null)),
            ]);
        }
    }

    /**
     * @param  array<int|string, array<string, mixed>>  $rows
     */
    private function syncBreaks(Barber $barber, array $rows): void
    {
        $barber->breaks()->delete();

        foreach ($rows as $row) {
            if (empty($row['day_of_week']) && (string) ($row['day_of_week'] ?? '') !== '0') {
                continue;
            }

            if (empty($row['start_time']) || empty($row['end_time'])) {
                continue;
            }

            $barber->breaks()->create([
                'day_of_week' => (int) $row['day_of_week'],
                'start_time' => Time::fromMinutes(Time::toMinutes($row['start_time'])),
                'end_time' => Time::fromMinutes(Time::toMinutes($row['end_time'])),
            ]);
        }
    }
}
