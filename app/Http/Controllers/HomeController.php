<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\Setting;
use App\Services\AvailabilityService;
use App\Support\Time;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Show the public landing page or the signed-in customer's home.
     */
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user && ! $user->isCustomer()) {
            return redirect()->route($user->homeRoute());
        }

        $services = Service::query()->active()->orderBy('price')->get();

        $nextAppointment = null;

        if ($user?->isCustomer()) {
            $nextAppointment = $user->appointments()
                ->with(['barber.user', 'services'])
                ->whereIn('status', [
                    AppointmentStatus::Pending,
                    AppointmentStatus::Confirmed,
                    AppointmentStatus::InProgress,
                ])
                ->whereDate('appointment_date', '>=', today())
                ->orderBy('appointment_date')
                ->orderBy('start_time')
                ->get()
                ->first(fn (Appointment $appointment) => $appointment->endsAt()->greaterThanOrEqualTo(now()));
        }

        $openTime = substr((string) Setting::get('open_time', '09:00'), 0, 5);
        $closeTime = substr((string) Setting::get('close_time', '19:00'), 0, 5);
        $nowMinutes = (now()->hour * 60) + now()->minute;
        $worksToday = (bool) (app(AvailabilityService::class)->days()[0]['open'] ?? false);

        return view('home', [
            'customer' => $user,
            'services' => $services,
            'nextAppointment' => $nextAppointment,
            'openTime' => $openTime,
            'closeTime' => $closeTime,
            'cancelCutoffHours' => Setting::integer('cancel_cutoff_hours', 2),
            'isOpenNow' => $worksToday
                && $nowMinutes >= Time::toMinutes($openTime)
                && $nowMinutes < Time::toMinutes($closeTime),
        ]);
    }
}
