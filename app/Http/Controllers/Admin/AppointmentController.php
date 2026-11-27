<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Exceptions\InvalidTransitionException;
use App\Exceptions\SlotUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreWalkInRequest;
use App\Http\Requests\Admin\UpdateAppointmentStatusRequest;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Services\AppointmentWorkflow;
use App\Services\BookingService;
use App\Support\Money;
use App\Support\Time;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    /**
     * The day board, week board and walk-in desk.
     */
    public function index(Request $request, AppointmentWorkflow $workflow): View
    {
        $this->authorize('viewAny', Appointment::class);

        $user = $request->user();
        $view = $request->query('view') === 'week' ? 'week' : 'day';
        $date = $this->resolveDate($request->query('date'));
        $status = $this->resolveStatus($request->query('status'));

        $allBarbers = Barber::query()
            ->with(['user', 'schedules', 'breaks'])
            ->where('is_active', true)
            ->whereHas('user', fn ($query) => $query->where('is_active', true))
            ->orderBy('id')
            ->get();

        $barberFilter = null;

        if ($user->isBarber()) {
            $barberFilter = $user->barber?->id;
            $barbers = $allBarbers->where('id', $barberFilter)->values();
        } else {
            $requestedBarber = (int) $request->query('barber', 0);

            if ($requestedBarber > 0 && $allBarbers->contains('id', $requestedBarber)) {
                $barberFilter = $requestedBarber;
            }

            $barbers = $barberFilter
                ? $allBarbers->where('id', $barberFilter)->values()
                : $allBarbers;
        }

        $rangeStart = $view === 'week'
            ? $date->copy()->startOfWeek(Carbon::MONDAY)
            : $date->copy();
        $rangeEnd = $view === 'week'
            ? $rangeStart->copy()->addDays(6)
            : $date->copy();

        $base = Appointment::query()
            ->with(['customer', 'barber.user', 'services', 'payment'])
            ->whereBetween('appointment_date', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
            ->when($barberFilter, fn ($query) => $query->where('barber_id', $barberFilter))
            ->orderBy('appointment_date')
            ->orderBy('start_time');

        $boardStatuses = $status
            ? [$status]
            : [AppointmentStatus::Pending, AppointmentStatus::Confirmed, AppointmentStatus::InProgress, AppointmentStatus::Completed];

        $boardAppointments = (clone $base)
            ->whereIn('status', array_map(fn (AppointmentStatus $value) => $value->value, $boardStatuses))
            ->get();

        $offBoard = (clone $base)
            ->whereIn('status', [AppointmentStatus::Cancelled->value, AppointmentStatus::NoShow->value])
            ->get();

        $openMinutes = Time::toMinutes(Setting::get('open_time', '09:00'));
        $closeMinutes = Time::toMinutes(Setting::get('close_time', '19:00'));
        $step = max(5, Setting::integer('slot_minutes', 30));

        $rows = [];

        for ($minutes = $openMinutes; $minutes < $closeMinutes; $minutes += $step) {
            $rows[] = $minutes;
        }

        $dayAppointments = $boardAppointments
            ->filter(fn (Appointment $appointment) => $appointment->appointment_date->isSameDay($date))
            ->values();

        $columns = $this->buildDayGrid($barbers, $dayAppointments, $rows, $step, $date);

        $weekColumns = collect(range(0, 6))->map(function (int $offset) use ($rangeStart, $boardAppointments, $barbers): array {
            $day = $rangeStart->copy()->addDays($offset);

            return [
                'date' => $day,
                'appointments' => $boardAppointments
                    ->filter(fn (Appointment $appointment) => $appointment->appointment_date->isSameDay($day))
                    ->values(),
                'closed' => ! $barbers->contains(
                    fn (Barber $barber) => $barber->schedules->contains('day_of_week', $day->dayOfWeek),
                ),
                'today' => $day->isToday(),
            ];
        })->all();

        $canCreate = $user->can('create', Appointment::class);

        return view('admin.appointments.index', [
            'date' => $date,
            'view' => $view,
            'status' => $status,
            'barberFilter' => $barberFilter,
            'allBarbers' => $allBarbers,
            'columns' => $columns,
            'rows' => $rows,
            'step' => $step,
            'openMinutes' => $openMinutes,
            'closeMinutes' => $closeMinutes,
            'weekColumns' => $weekColumns,
            'rangeStart' => $rangeStart,
            'rangeEnd' => $rangeEnd,
            'offBoard' => $offBoard,
            'boardAppointments' => $boardAppointments,
            'statusOptions' => [
                '' => 'All',
                AppointmentStatus::Pending->value => 'Pending',
                AppointmentStatus::Confirmed->value => 'Confirmed',
                AppointmentStatus::InProgress->value => 'In Progress',
                AppointmentStatus::Completed->value => 'Completed',
            ],
            'boardConfig' => [
                'appointments' => $this->appointmentPayload($boardAppointments, $workflow, $user),
                'walkIn' => $this->walkInConfig($allBarbers, $date, $canCreate),
            ],
        ]);
    }

    /**
     * FullCalendar events endpoint for week view.
     */
    public function events(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Appointment::class);

        $user = $request->user();
        $startStr = $request->query('start');
        $endStr = $request->query('end');

        $barberFilter = null;
        if ($user->isBarber()) {
            $barberFilter = $user->barber?->id;
        } elseif ($request->filled('barber')) {
            $requestedBarber = (int) $request->query('barber');
            if ($requestedBarber > 0) {
                $barberFilter = $requestedBarber;
            }
        }

        $startDate = $startStr ? Carbon::parse($startStr)->toDateString() : today()->startOfWeek(Carbon::MONDAY)->toDateString();
        $endDate = $endStr ? Carbon::parse($endStr)->toDateString() : today()->endOfWeek(Carbon::SUNDAY)->toDateString();

        $appointments = Appointment::query()
            ->with(['customer', 'barber.user', 'services', 'payment'])
            ->whereBetween('appointment_date', [$startDate, $endDate])
            ->when($barberFilter, fn ($query) => $query->where('barber_id', $barberFilter))
            ->whereNotIn('status', [AppointmentStatus::Cancelled->value, AppointmentStatus::NoShow->value])
            ->get();

        $events = $appointments->map(function (Appointment $appointment): array {
            $date = $appointment->appointment_date->toDateString();
            $start = $date . 'T' . $appointment->start_time;
            $end = $date . 'T' . $appointment->end_time;

            [$bg, $text, $border] = match ($appointment->status) {
                AppointmentStatus::Pending => ['#EDEDED', '#000000', '#CCCCCC'],
                AppointmentStatus::Confirmed => ['#FFFFFF', '#000000', '#000000'],
                AppointmentStatus::InProgress => ['#E6E2D1', '#000000', '#000000'],
                AppointmentStatus::Completed => ['#000000', '#FFFFFF', '#000000'],
                default => ['#EDEDED', '#7A7A7A', '#E3E0D0'],
            };

            return [
                'id' => (string) $appointment->id,
                'title' => ($appointment->barber?->user ? '[' . $appointment->barber->user->name . '] ' : '') . $appointment->customerName() . ' · ' . $appointment->serviceNames(),
                'start' => $start,
                'end' => $end,
                'backgroundColor' => $bg,
                'textColor' => $text,
                'borderColor' => $border,
                'extendedProps' => [
                    'id' => $appointment->id,
                    'customer' => $appointment->customerName(),
                    'barber' => $appointment->barber?->user?->name,
                    'services' => $appointment->serviceNames(),
                    'status' => $appointment->status->value,
                    'status_label' => $appointment->status->label(),
                ],
            ];
        })->values()->all();

        // Also add break events for visual clarity
        $barbers = Barber::query()
            ->with(['breaks', 'user'])
            ->where('is_active', true)
            ->when($barberFilter, fn ($query) => $query->where('id', $barberFilter))
            ->get();

        $startCarbon = Carbon::parse($startDate);
        $endCarbon = Carbon::parse($endDate);

        for ($cursor = $startCarbon->copy(); $cursor->lte($endCarbon); $cursor->addDay()) {
            $dow = $cursor->dayOfWeek;
            $dateStr = $cursor->toDateString();

            foreach ($barbers as $barber) {
                $breaks = $barber->breaks->where('day_of_week', $dow);
                foreach ($breaks as $break) {
                    $events[] = [
                        'id' => 'break-' . $barber->id . '-' . $dateStr . '-' . $break->id,
                        'title' => 'BREAK (' . $barber->user->name . ')',
                        'start' => $dateStr . 'T' . $break->start_time,
                        'end' => $dateStr . 'T' . $break->end_time,
                        'backgroundColor' => '#EDEDED',
                        'textColor' => '#7A7A7A',
                        'borderColor' => '#E3E0D0',
                        'extendedProps' => [
                            'isBreak' => true,
                        ],
                    ];
                }
            }
        }

        return response()->json($events);
    }

    /**
     * Add a walk-in from the desk using the same availability rules as online booking.
     */
    public function store(StoreWalkInRequest $request, BookingService $bookings): RedirectResponse
    {
        $data = $request->validated();
        $service = Service::query()->findOrFail($data['service_id']);
        $barber = ! empty($data['barber_id']) ? Barber::query()->find($data['barber_id']) : null;
        $customer = ! empty($data['customer_id']) ? User::query()->find($data['customer_id']) : null;

        try {
            $appointment = $bookings->bookWalkIn(
                $customer,
                $customer === null ? ($data['walk_in_name'] ?? null) : null,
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

        return back()->with(
            'success',
            $appointment->customerName().' checked in for '.$appointment->serviceNames()
                .' at '.Time::display($appointment->start_time).'.',
        );
    }

    public function updateStatus(
        UpdateAppointmentStatusRequest $request,
        Appointment $appointment,
        AppointmentWorkflow $workflow,
    ): RedirectResponse|JsonResponse {
        $this->authorize('updateStatus', $appointment);

        $to = AppointmentStatus::from($request->validated('status'));

        if ($request->user()->isBarber() && $to !== AppointmentStatus::InProgress) {
            abort(403, 'Barbers may only start appointments (move to in progress).');
        }

        try {
            $workflow->transition($appointment, $to, $request->user());
        } catch (InvalidTransitionException $exception) {
            if ($request->wantsJson()) {
                return response()->json(['error' => $exception->getMessage()], 422);
            }
            return back()->with('error', $exception->getMessage());
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $appointment->customerName().' is now '.strtolower($to->label()).'.',
            ]);
        }

        return back()->with(
            'success',
            $appointment->customerName().' is now '.strtolower($to->label()).'.',
        );
    }

    /**
     * @param  Collection<int, Barber>  $barbers
     * @param  Collection<int, Appointment>  $appointments
     * @param  array<int, int>  $rows
     * @return array<int, array{barber: Barber, count: int, cells: array<int, array<string, mixed>>}>
     */
    private function buildDayGrid(Collection $barbers, Collection $appointments, array $rows, int $step, Carbon $date): array
    {
        $dayOfWeek = $date->dayOfWeek;

        return $barbers->map(function (Barber $barber) use ($appointments, $rows, $step, $date, $dayOfWeek): array {
            $own = $appointments->where('barber_id', $barber->id)->values();
            $schedule = $barber->schedules->firstWhere('day_of_week', $dayOfWeek);
            $breaks = $barber->breaks->where('day_of_week', $dayOfWeek);

            $hasShift = $schedule !== null;
            $shiftStart = $hasShift ? Time::toMinutes($schedule->start_time) : 0;
            $shiftEnd = $hasShift ? Time::toMinutes($schedule->end_time) : 0;

            $cells = [];

            foreach ($rows as $rowIndex => $minutes) {
                $timeStr = Time::fromMinutes($minutes);
                $displayTime = Time::display($timeStr);

                if (! $hasShift || $minutes < $shiftStart || $minutes >= $shiftEnd) {
                    $cells[$rowIndex] = [
                        'type' => 'off',
                        'minutes' => $minutes,
                        'time' => $timeStr,
                        'display_time' => $displayTime,
                    ];
                    continue;
                }

                // Check for appointment covering this slot
                $appointment = $own->first(function (Appointment $appt) use ($minutes): bool {
                    $start = Time::toMinutes($appt->start_time);
                    $end = Time::toMinutes($appt->end_time);

                    return $start <= $minutes && $minutes < $end;
                });

                if ($appointment) {
                    $start = Time::toMinutes($appointment->start_time);
                    $isContinuation = $minutes > $start;

                    $cells[$rowIndex] = [
                        'type' => 'appointment',
                        'appointment' => $appointment,
                        'appointment_id' => $appointment->id,
                        'is_continuation' => $isContinuation,
                        'client_name' => $appointment->customerName(),
                        'service_label' => $isContinuation ? $appointment->serviceNames().' · cont.' : $appointment->serviceNames(),
                        'status' => $appointment->status->value,
                        'minutes' => $minutes,
                        'time' => $timeStr,
                        'display_time' => $displayTime,
                    ];
                    continue;
                }

                // Check for break covering this slot
                $isBreak = $breaks->contains(function ($b) use ($minutes): bool {
                    $bStart = Time::toMinutes($b->start_time);
                    $bEnd = Time::toMinutes($b->end_time);

                    return $bStart <= $minutes && $minutes < $bEnd;
                });

                if ($isBreak) {
                    $cells[$rowIndex] = [
                        'type' => 'break',
                        'label' => 'BREAK',
                        'minutes' => $minutes,
                        'time' => $timeStr,
                        'display_time' => $displayTime,
                    ];
                    continue;
                }

                // Empty slot
                $cells[$rowIndex] = [
                    'type' => 'empty',
                    'barber_id' => $barber->id,
                    'minutes' => $minutes,
                    'time' => $timeStr,
                    'display_time' => $displayTime,
                    'date' => $date->toDateString(),
                ];
            }

            return [
                'barber' => $barber,
                'count' => $own->count(),
                'cells' => $cells,
            ];
        })->all();
    }

    /**
     * @param  Collection<int, Appointment>  $appointments
     * @return array<int, array<string, mixed>>
     */
    private function appointmentPayload(Collection $appointments, AppointmentWorkflow $workflow, ?User $user = null): array
    {
        return $appointments->mapWithKeys(function (Appointment $appointment) use ($workflow, $user): array {
            $allowed = $workflow->allowedTransitions($appointment, $user);
            $actions = collect($allowed)
                ->map(fn (AppointmentStatus $to) => [
                    'value' => $to->value,
                    'label' => $this->actionLabel($to),
                    'tone' => $this->actionTone($to),
                ])
                ->values()
                ->all();

            $canRecordPayment = $appointment->status === AppointmentStatus::InProgress
                && $user?->hasRole(UserRole::Admin, UserRole::Staff);

            return [$appointment->id => [
                'id' => $appointment->id,
                'customer' => $appointment->customerName(),
                'phone' => $appointment->customer?->phone,
                'customer_url' => $appointment->customer
                    ? route('admin.customers.show', $appointment->customer)
                    : null,
                'barber' => $appointment->barber?->user?->name ?? 'Unassigned',
                'services' => $appointment->serviceNames(),
                'date' => $appointment->appointment_date->format('D, M j, Y'),
                'time' => Time::display($appointment->start_time).' – '.Time::display($appointment->end_time),
                'status' => $appointment->status->value,
                'status_label' => $appointment->status->label(),
                'source' => $appointment->source->label(),
                'notes' => $appointment->notes,
                'total' => Money::format($appointment->services->sum(fn ($service) => (float) $service->pivot->price)),
                'paid' => $appointment->payment ? Money::format($appointment->payment->amount) : null,
                'payment_url' => $canRecordPayment
                    ? route('admin.payments.create', ['appointment_id' => $appointment->id])
                    : null,
                'actions' => $actions,
                'status_url' => route('admin.appointments.status', $appointment),
            ]];
        })->all();
    }

    /**
     * @param  Collection<int, Barber>  $barbers
     * @return array<string, mixed>
     */
    private function walkInConfig(Collection $barbers, Carbon $date, bool $canCreate): array
    {
        if (! $canCreate) {
            return [
                'enabled' => false,
                'services' => [],
                'barbers' => [],
                'customers' => [],
                'slotsUrl' => route('booking.slots'),
                'date' => $date->toDateString(),
                'openOnLoad' => false,
            ];
        }

        return [
            'enabled' => true,
            'services' => Service::query()->active()->orderBy('name')->get()
                ->map(fn (Service $service) => [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price_label' => Money::format($service->price),
                    'duration_minutes' => $service->duration_minutes,
                ])->values()->all(),
            'barbers' => $barbers->map(fn (Barber $barber) => [
                'id' => $barber->id,
                'name' => $barber->user->name,
            ])->values()->all(),
            'customers' => User::query()
                ->where('role', UserRole::Customer)
                ->where('is_active', true)
                ->orderBy('name')
                ->limit(500)
                ->get()
                ->map(fn (User $customer) => [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'phone' => $customer->phone,
                ])->values()->all(),
            'slotsUrl' => route('booking.slots'),
            'date' => $date->toDateString(),
            'serviceId' => old('service_id'),
            'barberId' => old('barber_id'),
            'startTime' => old('start_time'),
            'customerId' => old('customer_id'),
            'walkInName' => old('walk_in_name'),
            'notes' => old('notes'),
            'openOnLoad' => $canCreate && old('_walk_in') === '1',
        ];
    }

    private function actionLabel(AppointmentStatus $to): string
    {
        return match ($to) {
            AppointmentStatus::Confirmed => 'Confirm booking',
            AppointmentStatus::InProgress => 'Start service',
            AppointmentStatus::Completed => 'Mark completed',
            AppointmentStatus::Cancelled => 'Cancel appointment',
            AppointmentStatus::NoShow => 'Mark no-show',
            default => $to->label(),
        };
    }

    private function actionTone(AppointmentStatus $to): string
    {
        return match ($to) {
            AppointmentStatus::Cancelled, AppointmentStatus::NoShow => 'danger',
            AppointmentStatus::Completed => 'primary',
            AppointmentStatus::InProgress => 'ivory',
            default => 'secondary',
        };
    }

    private function resolveDate(mixed $value): Carbon
    {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
            try {
                return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
            } catch (\Throwable) {
                // Fall through to today.
            }
        }

        return today();
    }

    private function resolveStatus(mixed $value): ?AppointmentStatus
    {
        $status = is_string($value) ? AppointmentStatus::tryFrom($value) : null;

        return $status?->occupiesSlot() ? $status : null;
    }
}
