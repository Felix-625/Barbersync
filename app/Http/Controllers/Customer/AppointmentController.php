<?php

namespace App\Http\Controllers\Customer;

use App\Enums\AppointmentStatus;
use App\Exceptions\CancellationNotAllowedException;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(Request $request, BookingService $bookings): View
    {
        $appointments = $request->user()
            ->appointments()
            ->with(['barber.user', 'services', 'payment'])
            ->get();

        $now = now();

        [$upcoming, $past] = $appointments->partition(
            fn (Appointment $appointment) => in_array(
                $appointment->status,
                [AppointmentStatus::Pending, AppointmentStatus::Confirmed, AppointmentStatus::InProgress],
                true,
            ) && $appointment->endsAt()->greaterThanOrEqualTo($now),
        );

        $upcoming = $upcoming->sortBy(fn (Appointment $appointment) => $appointment->startsAt()->timestamp)->values();
        $past = $past->sortByDesc(fn (Appointment $appointment) => $appointment->startsAt()->timestamp)->values();

        return view('customer.appointments', [
            'upcoming' => $upcoming,
            'past' => $past,
            'cancellable' => $upcoming->mapWithKeys(
                fn (Appointment $appointment) => [$appointment->id => $bookings->canCancel($appointment)],
            )->all(),
            'cancelCutoffHours' => $bookings->cutoffHours(),
        ]);
    }

    public function cancel(Appointment $appointment, BookingService $bookings): RedirectResponse
    {
        $this->authorize('cancel', $appointment);

        try {
            $bookings->cancel($appointment);
        } catch (CancellationNotAllowedException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('customer.appointments.index')
            ->with('success', 'Your appointment was cancelled.');
    }
}
