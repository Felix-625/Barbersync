<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use App\Services\UserManager;
use App\Support\CaseInsensitive;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request, UserManager $manager): View
    {
        $this->authorize('viewAny', User::class);

        $search = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');

        $users = User::query()
            ->whereIn('role', [UserRole::Admin, UserRole::Staff, UserRole::Barber])
            ->with('barber')
            ->when($search !== '', function ($query) use ($search): void {
                $operator = CaseInsensitive::operator();
                $like = CaseInsensitive::contains($search);

                $query->where(function ($query) use ($operator, $like): void {
                    $query->where('name', $operator, $like)
                        ->orWhere('email', $operator, $like)
                        ->orWhere('phone', $operator, $like);
                });
            })
            ->when(
                in_array($role, [UserRole::Admin->value, UserRole::Staff->value, UserRole::Barber->value], true),
                fn ($query) => $query->where('role', $role),
            )
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'role' => $role,
            'ownerCount' => User::query()->where('role', UserRole::Admin)->count(),
            'staffCount' => User::query()->where('role', UserRole::Staff)->count(),
            'barberCount' => User::query()->where('role', UserRole::Barber)->count(),
            'primaryOwnerId' => $manager->primaryOwner()?->id,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.users.form', [
            'user' => new User(['role' => UserRole::Staff, 'is_active' => true]),
            'isPrimaryOwner' => false,
        ]);
    }

    public function store(UserRequest $request, UserManager $manager): RedirectResponse
    {
        $user = $manager->create($request->validated());

        return redirect()
            ->route('admin.users.index')
            ->with('success', $user->name.' can now sign in as a '.$user->role->label().'.');
    }

    public function edit(User $user, UserManager $manager): View|RedirectResponse
    {
        $this->authorize('update', $user);

        if (! $user->hasRole(UserRole::Admin, UserRole::Staff)) {
            return $this->redirectToOwnerModule($user);
        }

        return view('admin.users.form', [
            'user' => $user,
            'isPrimaryOwner' => $manager->isPrimaryOwner($user),
        ]);
    }

    public function update(
        UserRequest $request,
        User $user,
        UserManager $manager,
    ): RedirectResponse {
        $this->authorize('update', $user);

        if (! $user->hasRole(UserRole::Admin, UserRole::Staff)) {
            return $this->redirectToOwnerModule($user);
        }

        $user = $manager->update($user, $request->validated());

        return redirect()
            ->route('admin.users.index')
            ->with('success', $user->name.' was updated.');
    }

    public function toggle(User $user, UserManager $manager): RedirectResponse
    {
        $this->authorize('toggle', $user);

        if (! $user->hasRole(UserRole::Admin, UserRole::Staff, UserRole::Barber)) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Customer accounts are managed from the Customers screen.');
        }

        try {
            $user = $manager->toggle($user);
        } catch (ValidationException $exception) {
            return redirect()
                ->route('admin.users.index')
                ->withErrors($exception->errors())
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', $user->name.' is now '.($user->is_active ? 'active' : 'inactive').'.');
    }

    private function redirectToOwnerModule(User $user): RedirectResponse
    {
        if ($user->isBarber() && $user->barber) {
            return redirect()
                ->route('admin.barbers.edit', $user->barber)
                ->with('error', 'Barber accounts are edited from the Barbers screen.');
        }

        if ($user->isCustomer()) {
            return redirect()
                ->route('admin.customers.show', $user)
                ->with('error', 'Customer accounts are managed from the Customers screen.');
        }

        return redirect()
            ->route('admin.users.index')
            ->with('error', 'That account cannot be edited here.');
    }
}
