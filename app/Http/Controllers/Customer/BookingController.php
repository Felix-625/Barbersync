<?php

namespace App\Http\Controllers\Customer;

use App\Exceptions\SlotUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\SlotRequest;
use App\Http\Requests\Customer\StoreBookingRequest;
use App\Models\Barber;
use App\Models\Service;
use App\Models\Setting;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Support\Money;
use App\Support\Time;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    /**
     * Show the booking flow. Guests may browse; only customers can confirm.
     */
    public function create(Request $request, AvailabilityService $availability): View
    {
        $services = Service::query()->active()->orderBy('price')->get();

        $barbers = Barber::query()
            ->with('user')
            ->active()
            ->whereHas('user', fn ($user) => $user->where('is_active', true))
            ->orderBy('id')
            ->get();

        $requestedService = (int) $request->query('service', 0);
        $serviceId = (int) old('service_id', $requestedService ?: $services->first()?->id);

        if ($serviceId !== 0 && ! $services->contains('id', $serviceId)) {
            $serviceId = (int) ($services->first()?->id ?? 0);
        }

        $barberId = old('barber_id');
        $barberId = $barberId !== null && $barberId !== '' && $barbers->contains('id', (int) $barberId)
            ? (int) $barberId
            : null;

        $days = $availability->days();
        $defaultDate = collect($days)->firstWhere('open', true)['date'] ?? today()->toDateString();

        // If the shop is already closed today, open the flow on the next working day.
        if ($defaultDate === today()->toDateString()
            && now()->hour * 60 + now()->minute >= Time::toMinutes(Setting::get('close_time', '19:00'))) {
            $nextOpen = collect($days)->first(
                fn (array $day) => $day['open'] && $day['date'] !== today()->toDateString(),
            );

            $defaultDate = $nextOpen['date'] ?? $defaultDate;
        }

        return view('customer.booking', [
            'services' => $services,
            'barbers' => $barbers,
            'cancelCutoffHours' => Setting::integer('cancel_cutoff_hours', 2),
            'config' => [
                'services' => $services->map(fn (Service $service) => [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => (float) $service->price,
                    'price_label' => Money::format($service->price),
                    'duration_minutes' => $service->duration_minutes,
                ])->values()->all(),
                'barbers' => $barbers->map(fn (Barber $barber) => [
                    'id' => $barber->id,
                    'name' => $barber->user->name,
                    'specialty' => $barber->specialty,
                ])->values()->all(),
                'days' => $days,
                'serviceId' => $serviceId ?: null,
                'barberId' => $barberId,
                'date' => (string) old('appointment_date', $defaultDate),
                'startTime' => old('start_time'),
                'notes' => old('notes', ''),
                'slotsUrl' => route('booking.slots'),
            ],
        ]);
    }

    public function slots(SlotRequest $request, AvailabilityService $availability): JsonResponse
    {
        $service = Service::query()->findOrFail($request->integer('service_id'));
        $barber = $request->filled('barber_id')
            ? Barber::query()->find($request->integer('barber_id'))
            : null;

        if ($request->filled('barber_id') && $barber === null) {
            return response()->json(['slots' => []]);
        }

        return response()->json([
            'slots' => $availability->slots($service, $barber, $request->string('date')->toString()),
        ]);
    }

    public function store(StoreBookingRequest $request, BookingService $bookings): RedirectResponse
    {
        $data = $request->validated();
        $service = Service::query()->findOrFail($data['service_id']);
        $barber = isset($data['barber_id']) ? Barber::query()->findOrFail($data['barber_id']) : null;

        try {
            $appointment = $bookings->book(
                $request->user(),
                $service,
                $barber,
                $data['appointment_date'],
                $data['start_time'],
                $data['notes'] ?? null,
            );
        } catch (SlotUnavailableException $exception) {
            return back()
                ->withInput()
                ->withErrors(['start_time' => $exception->getMessage()]);
        }

        return redirect()
            ->route('customer.appointments.index')
            ->with('success', 'Booked for '.$appointment->appointment_date->format('D, M j').' at '
                .Time::display($appointment->start_time).' with '.$appointment->barber->user->name.'.');
    }
}
