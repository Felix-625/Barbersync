<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserManager
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): User
    {
        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'role' => UserRole::from($data['role']),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'email_verified_at' => now(),
        ]);

        $this->audit->log('user.created', [
            'user_id' => $user->id,
            'name' => $user->name,
            'role' => $user->role->value,
        ]);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data): User
    {
        $this->guardProtectedAccount($user, $data);

        return DB::transaction(function () use ($user, $data): User {
            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'role' => UserRole::from($data['role']),
                'is_active' => (bool) ($data['is_active'] ?? false),
            ]);

            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }

            $user->save();

            if ($user->isBarber() && $user->barber) {
                $user->barber->update(['is_active' => $user->is_active]);
            }

            $this->audit->log('user.updated', [
                'user_id' => $user->id,
                'name' => $user->name,
                'role' => $user->role->value,
                'is_active' => $user->is_active,
            ]);

            return $user;
        });
    }

    /**
     * Deactivate or reactivate an account while protecting the owner and the
     * account currently signed in.
     */
    public function toggle(User $user): User
    {
        if ($user->is(auth()->user())) {
            throw ValidationException::withMessages([
                'user' => 'You cannot deactivate the account you are signed in with.',
            ]);
        }

        if ($this->isPrimaryOwner($user)) {
            throw ValidationException::withMessages([
                'user' => 'The shop owner account cannot be deactivated.',
            ]);
        }

        if ($user->isAdmin() && $user->is_active && $this->activeOwnerCount() <= 1) {
            throw ValidationException::withMessages([
                'user' => 'Keep at least one active owner account.',
            ]);
        }

        return DB::transaction(function () use ($user): User {
            $user->update(['is_active' => ! $user->is_active]);

            if ($user->isBarber() && $user->barber) {
                $user->barber->update(['is_active' => $user->is_active]);
            }

            $this->audit->log('user.toggled', [
                'user_id' => $user->id,
                'name' => $user->name,
                'role' => $user->role->value,
                'is_active' => $user->is_active,
            ]);

            return $user;
        });
    }

    public function primaryOwner(): ?User
    {
        return User::query()
            ->where('role', UserRole::Admin)
            ->orderBy('id')
            ->first();
    }

    public function isPrimaryOwner(User $user): bool
    {
        return $this->primaryOwner()?->is($user) ?? false;
    }

    private function activeOwnerCount(): int
    {
        return User::query()
            ->where('role', UserRole::Admin)
            ->where('is_active', true)
            ->count();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function guardProtectedAccount(User $user, array $data): void
    {
        $newRole = UserRole::tryFrom((string) ($data['role'] ?? ''));
        $newActive = (bool) ($data['is_active'] ?? false);

        if ($user->is(auth()->user()) && $newRole !== $user->role) {
            throw ValidationException::withMessages([
                'role' => 'You cannot change your own role.',
            ]);
        }

        if ($this->isPrimaryOwner($user)) {
            if ($newRole !== UserRole::Admin) {
                throw ValidationException::withMessages([
                    'role' => 'The shop owner account must stay an owner.',
                ]);
            }

            if (! $newActive) {
                throw ValidationException::withMessages([
                    'is_active' => 'The shop owner account cannot be deactivated.',
                ]);
            }
        }

        if (
            $user->isAdmin()
            && $user->is_active
            && $newRole !== UserRole::Admin
            && $this->activeOwnerCount() <= 1
        ) {
            throw ValidationException::withMessages([
                'role' => 'Keep at least one active owner account.',
            ]);
        }
    }
}
