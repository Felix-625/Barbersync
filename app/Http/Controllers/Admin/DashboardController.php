<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Payment;
use App\Models\Service;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = today();
        $user = auth()->user();

        // 1. Today's Appointments Card
        $todayAppointmentsQuery = Appointment::query()
            ->whereDate('appointment_date', $today)
            ->whereNotIn('status', [AppointmentStatus::Cancelled->value, AppointmentStatus::NoShow->value]);

        $todayAppointmentsCount = (clone $todayAppointmentsQuery)->count();
        $todayCompletedCount = (clone $todayAppointmentsQuery)
            ->where('status', AppointmentStatus::Completed->value)
            ->count();
        $todayRemainingCount = max(0, $todayAppointmentsCount - $todayCompletedCount);

        // 2. Pending Bookings Card
        $pendingBookingsCount = Appointment::query()
            ->where('status', AppointmentStatus::Pending->value)
            ->count();

        // 3. Today's Income & comparison vs same weekday last week
        $todayIncome = (float) Payment::query()
            ->whereDate('paid_at', $today)
            ->sum('amount');

        $lastWeekDay = $today->copy()->subWeek();
        $lastWeekDayName = $today->format('l');
        $lastWeekIncome = (float) Payment::query()
            ->whereDate('paid_at', $lastWeekDay)
            ->sum('amount');

        if ($lastWeekIncome > 0) {
            $diffPercent = round((($todayIncome - $lastWeekIncome) / $lastWeekIncome) * 100);
            $incomeComparison = ($diffPercent >= 0 ? '+' : '') . $diffPercent . '% vs. last ' . $lastWeekDayName;
        } elseif ($todayIncome > 0) {
            $incomeComparison = '+100% vs. last ' . $lastWeekDayName;
        } else {
            $incomeComparison = '0% vs. last ' . $lastWeekDayName;
        }

        // 4. Barbers On Duty
        $dayOfWeek = $today->dayOfWeek;
        $allActiveBarbers = Barber::query()
            ->with(['user', 'schedules'])
            ->where('is_active', true)
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->get();

        $barbersOnDuty = $allActiveBarbers->filter(function (Barber $barber) use ($dayOfWeek): bool {
            return $barber->schedules->contains('day_of_week', $dayOfWeek);
        })->values();

        $barbersDutyRatio = $barbersOnDuty->count() . ' / ' . $allActiveBarbers->count();
        $barbersOnDutyNames = $barbersOnDuty->map(fn ($b) => $b->user->name)->implode(' · ');

        // 5. Today's Schedule Table
        $todaySchedule = Appointment::query()
            ->with(['customer', 'barber.user', 'services'])
            ->whereDate('appointment_date', $today)
            ->whereNotIn('status', [AppointmentStatus::Cancelled->value, AppointmentStatus::NoShow->value])
            ->orderBy('start_time')
            ->get();

        // 6. Top Services (Last 30 Days)
        $topServicesQuery = DB::table('appointment_service')
            ->join('appointments', 'appointments.id', '=', 'appointment_service.appointment_id')
            ->join('services', 'services.id', '=', 'appointment_service.service_id')
            ->where('appointments.appointment_date', '>=', $today->copy()->subDays(30)->toDateString())
            ->whereNotIn('appointments.status', [AppointmentStatus::Cancelled->value, AppointmentStatus::NoShow->value])
            ->select('services.id', 'services.name', DB::raw('count(*) as count'))
            ->groupBy('services.id', 'services.name')
            ->orderByDesc('count')
            ->limit(4)
            ->get();

        $totalTopCount = $topServicesQuery->sum('count');

        $topServices = $topServicesQuery->map(function ($item) use ($totalTopCount): array {
            return [
                'name' => $item->name,
                'count' => (int) $item->count,
                'percentage' => $totalTopCount > 0 ? (int) round(($item->count / $totalTopCount) * 100) : 0,
            ];
        })->all();

        if (count($topServices) < 4) {
            $existingNames = array_column($topServices, 'name');
            $additionalServices = Service::query()
                ->where('is_active', true)
                ->whereNotIn('name', $existingNames)
                ->limit(4 - count($topServices))
                ->get();

            foreach ($additionalServices as $addl) {
                $topServices[] = [
                    'name' => $addl->name,
                    'count' => 0,
                    'percentage' => 0,
                ];
            }
        }

        // 7. Weekly Bookings (Mon-Sun Vertical Bars)
        $weekStart = $today->copy()->startOfWeek(CarbonInterface::MONDAY);
        $weekEnd = $today->copy()->endOfWeek(CarbonInterface::SUNDAY);

        $weekCounts = Appointment::query()
            ->whereBetween('appointment_date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->whereNotIn('status', [AppointmentStatus::Cancelled->value, AppointmentStatus::NoShow->value])
            ->select('appointment_date', DB::raw('count(*) as count'))
            ->groupBy('appointment_date')
            ->pluck('count', 'appointment_date');

        $maxWeeklyCount = max(1, $weekCounts->max() ?? 1);

        $weeklyDays = [];
        $dayLetters = ['M', 'T', 'W', 'T', 'F', 'S', 'S'];

        for ($i = 0; $i < 7; $i++) {
            $day = $weekStart->copy()->addDays($i);
            $dateStr = $day->toDateString();
            $count = (int) ($weekCounts[$dateStr] ?? 0);
            $isToday = $day->isToday();

            $heightPercent = $maxWeeklyCount > 0 && $count > 0
                ? max(20, (int) round(($count / $maxWeeklyCount) * 100))
                : 15;

            $weeklyDays[] = [
                'letter' => $dayLetters[$i],
                'date' => $day,
                'count' => $count,
                'is_today' => $isToday,
                'height_percent' => $heightPercent,
            ];
        }

        $greetingName = $user->role === UserRole::Admin ? 'Owner' : $user->name;
        $subtitle = $today->format('l, F j, Y') . ' · Welcome back, ' . $greetingName;

        return view('admin.dashboard', [
            'subtitle' => $subtitle,
            'todayAppointmentsCount' => $todayAppointmentsCount,
            'todayCompletedCount' => $todayCompletedCount,
            'todayRemainingCount' => $todayRemainingCount,
            'pendingBookingsCount' => $pendingBookingsCount,
            'todayIncome' => $todayIncome,
            'incomeComparison' => $incomeComparison,
            'barbersDutyRatio' => $barbersDutyRatio,
            'barbersOnDutyNames' => $barbersOnDutyNames,
            'todaySchedule' => $todaySchedule,
            'topServices' => $topServices,
            'weeklyDays' => $weeklyDays,
        ]);
    }
}
