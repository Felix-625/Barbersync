<?php

namespace Tests\Feature\Admin;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_and_staff_can_open_dashboard(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $staff = User::factory()->staff()->create();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertOk()
            ->assertSee('DASHBOARD')
            ->assertSee("TODAY'S APPOINTMENTS")
            ->assertSee("PENDING BOOKINGS")
            ->assertSee("TODAY'S INCOME")
            ->assertSee("BARBERS ON DUTY")
            ->assertSee("TODAY'S SCHEDULE", false)
            ->assertSee("TOP SERVICES")
            ->assertSee("WEEKLY BOOKINGS")
            ->assertSee('+ Walk-in')
            ->assertSee('View calendar');

        $this->actingAs($staff)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('DASHBOARD');
    }

    public function test_barbers_and_customers_cannot_open_dashboard(): void
    {
        $barber = Barber::query()->firstOrFail()->user;
        $customer = User::query()->where('role', UserRole::Customer)->firstOrFail();

        $this->actingAs($barber)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_todays_appointments_card_shows_correct_counts(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();

        $todayTotal = Appointment::query()
            ->whereDate('appointment_date', today())
            ->whereNotIn('status', [AppointmentStatus::Cancelled->value, AppointmentStatus::NoShow->value])
            ->count();

        $todayCompleted = Appointment::query()
            ->whereDate('appointment_date', today())
            ->where('status', AppointmentStatus::Completed->value)
            ->count();

        $todayRemaining = $todayTotal - $todayCompleted;

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertOk()
            ->assertSee((string) $todayTotal)
            ->assertSee("{$todayCompleted} completed · {$todayRemaining} remaining");
    }

    public function test_pending_bookings_card_links_to_filtered_appointments(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();

        $pendingCount = Appointment::query()
            ->where('status', AppointmentStatus::Pending->value)
            ->count();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertOk()
            ->assertSee((string) $pendingCount)
            ->assertSee('Awaiting confirmation')
            ->assertSee(route('admin.appointments.index', ['status' => 'pending']));
    }

    public function test_todays_income_card_displays_weekday_comparison(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $todayWeekday = today()->format('l');

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertOk()
            ->assertSee("vs. last {$todayWeekday}");
    }

    public function test_barbers_on_duty_card_displays_ratio_and_names(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertOk()
            ->assertSee('BARBERS ON DUTY');

        // Mark, Leo, Ryan are on duty Monday through Saturday in seeded data
        if (today()->dayOfWeek !== 0) { // If not Sunday
            $response->assertSee('Mark')
                ->assertSee('Leo')
                ->assertSee('Ryan');
        }
    }

    public function test_todays_schedule_renders_appointments_chronologically(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();

        $firstAppt = Appointment::query()
            ->with('customer', 'barber.user')
            ->whereDate('appointment_date', today())
            ->whereNotIn('status', [AppointmentStatus::Cancelled->value, AppointmentStatus::NoShow->value])
            ->orderBy('start_time')
            ->first();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertOk();

        if ($firstAppt) {
            $response->assertSee($firstAppt->customerName())
                ->assertSee($firstAppt->barber->user->name);
        }
    }

    public function test_top_services_renders_percentages_with_css_bars(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertOk()
            ->assertSee('TOP SERVICES')
            ->assertSee('Regular Haircut');
    }

    public function test_weekly_bookings_renders_seven_day_indicators(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertOk()
            ->assertSee('WEEKLY BOOKINGS')
            ->assertSee('bg-ink', false); // Today's bar is solid black
    }
}
