<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Payment;
use App\Models\User;
use App\Support\CaseInsensitive;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $customers = User::query()
            ->where('role', UserRole::Customer)
            ->withCount('appointments')
            ->withMax('appointments as last_visit', 'appointment_date')
            ->when($search !== '', function ($query) use ($search): void {
                $operator = CaseInsensitive::operator();
                $like = CaseInsensitive::contains($search);

                $query->where(function ($query) use ($operator, $like): void {
                    $query->where('name', $operator, $like)
                        ->orWhere('email', $operator, $like)
                        ->orWhere('phone', $operator, $like);
                });
            })
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
            'search' => $search,
            'status' => $status,
            'totalCount' => User::query()->where('role', UserRole::Customer)->count(),
            'newThisMonth' => User::query()
                ->where('role', UserRole::Customer)
                ->where('created_at', '>=', now()->startOfMonth())
                ->count(),
        ]);
    }

    public function show(User $customer): View
    {
        $this->authorize('view', $customer);

        abort_unless($customer->isCustomer(), 404);

        $customer->load([
            'appointments' => fn ($query) => $query
                ->with(['services', 'barber.user', 'payment'])
                ->orderByDesc('appointment_date')
                ->orderByDesc('start_time'),
        ]);

        $totalPaid = Payment::query()
            ->whereHas('appointment', fn ($query) => $query->where('customer_id', $customer->id))
            ->sum('amount');

        $completedCount = $customer->appointments
            ->where('status', AppointmentStatus::Completed)
            ->count();

        $upcomingCount = $customer->appointments
            ->filter(fn (Appointment $appointment) => $appointment->appointment_date->gte(today())
                && ! in_array($appointment->status, [AppointmentStatus::Cancelled, AppointmentStatus::NoShow], true))
            ->count();

        return view('admin.customers.show', [
            'customer' => $customer,
            'totalPaid' => (float) $totalPaid,
            'completedCount' => $completedCount,
            'upcomingCount' => $upcomingCount,
        ]);
    }
}
