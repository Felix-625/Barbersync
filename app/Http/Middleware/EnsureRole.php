<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Allow the request only when the signed-in user holds one of the given roles.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'));
        }

        if (! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'login' => 'This account has been deactivated. Please contact the shop owner.',
            ]);
        }

        $allowed = array_values(array_filter(
            $roles,
            fn (string $role) => UserRole::tryFrom($role) !== null,
        ));

        if ($allowed === [] || $user->hasRole(...$allowed)) {
            return $next($request);
        }

        abort(403, 'You do not have permission to open this page.');
    }
}
