<?php

namespace Tests\Feature;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonInterface;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_builds_the_demo_shop(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::query()->where('role', UserRole::Admin)->count());
        $this->assertSame(3, User::query()->where('role', UserRole::Barber)->count());
        $this->assertSame(8, User::query()->where('role', UserRole::Customer)->count());

        $this->assertSame(3, Barber::query()->count());
        $this->assertSame(18, Barber::query()->withCount('schedules')->get()->sum('schedules_count'));
        $this->assertSame(6, Barber::query()->withCount('breaks')->get()->sum('breaks_count'));
        $this->assertSame(5, Service::query()->count());

        $this->assertSame(30, Setting::integer('slot_minutes'));
        $this->assertSame(2, Setting::integer('cancel_cutoff_hours'));
        $this->assertFalse(Setting::boolean('auto_confirm'));
        $this->assertSame('BarberSync', Setting::get('shop_name'));
        $this->assertSame('09:00', Setting::get('open_time'));
        $this->assertSame('19:00', Setting::get('close_time'));

        foreach ([
            'Regular Haircut' => 150,
            'Beard Trim' => 80,
            'Hair + Beard' => 230,
            'Hair Color' => 500,
            'Shave' => 100,
        ] as $name => $price) {
            $this->assertDatabaseHas('services', [
                'name' => $name,
                'price' => $price,
            ]);
        }

        $this->assertSame(9, Appointment::query()->whereDate('appointment_date', today())->count());

        $walkIn = Appointment::query()
            ->whereDate('appointment_date', today())
            ->where('walk_in_name', 'Walk-in')
            ->firstOrFail();

        $this->assertSame(AppointmentStatus::Pending, $walkIn->status);
        $this->assertSame(AppointmentSource::WalkIn, $walkIn->source);

        $this->assertSame(2, Appointment::query()
            ->whereDate('appointment_date', today())
            ->where('status', AppointmentStatus::Completed)
            ->count());

        $this->assertSame(73, Payment::query()->count());
        $this->assertSame(2, Payment::query()
            ->whereHas('appointment', fn ($query) => $query->whereDate('appointment_date', today()))
            ->count());

        Payment::query()->get()->each(function (Payment $payment): void {
            $this->assertMatchesRegularExpression('/^BS-\d{8}-\d{4}$/', $payment->receipt_no);
        });

        $this->assertSame(3, User::query()
            ->where('role', UserRole::Barber)
            ->where('is_active', true)
            ->count());
    }

    public function test_history_has_four_paid_trading_days_in_the_expected_range(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tradingDays = collect(range(1, 10))
            ->map(fn (int $daysAgo) => today()->subDays($daysAgo))
            ->reject(fn (CarbonInterface $date) => $date->dayOfWeek === 0)
            ->take(4)
            ->values();

        $this->assertCount(4, $tradingDays);

        foreach ($tradingDays as $date) {
            $appointments = Appointment::query()
                ->whereDate('appointment_date', $date)
                ->get();

            $this->assertGreaterThanOrEqual(14, $appointments->count());
            $this->assertLessThanOrEqual(21, $appointments->count());
            $this->assertTrue($appointments->every(
                fn (Appointment $appointment) => $appointment->status === AppointmentStatus::Completed,
            ));

            $sales = (float) Payment::query()
                ->whereHas('appointment', fn ($query) => $query->whereDate('appointment_date', $date))
                ->sum('amount');

            $this->assertGreaterThanOrEqual(3300, $sales);
            $this->assertLessThanOrEqual(5100, $sales);
        }
    }

    public function test_database_seeder_is_idempotent_for_the_same_day(): void
    {
        $this->seed(DatabaseSeeder::class);

        $snapshot = [
            'users' => User::query()->count(),
            'barbers' => Barber::query()->count(),
            'appointments' => Appointment::query()->count(),
            'lines' => DB::table('appointment_service')->count(),
            'payments' => Payment::query()->count(),
            'services' => Service::query()->count(),
            'settings' => Setting::query()->count(),
        ];

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($snapshot['users'], User::query()->count());
        $this->assertSame($snapshot['barbers'], Barber::query()->count());
        $this->assertSame($snapshot['appointments'], Appointment::query()->count());
        $this->assertSame($snapshot['lines'], DB::table('appointment_service')->count());
        $this->assertSame($snapshot['payments'], Payment::query()->count());
        $this->assertSame($snapshot['services'], Service::query()->count());
        $this->assertSame($snapshot['settings'], Setting::query()->count());
    }
}
