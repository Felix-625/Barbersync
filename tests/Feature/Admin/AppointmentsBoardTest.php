<?php

namespace Tests\Feature\Admin;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Barber;
use App\Models\BarberBreak;
use App\Models\BarberSchedule;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentsBoardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_and_staff_can_view_day_board(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $staff = User::factory()->staff()->create();

        $response = $this->actingAs($admin)->get(route('admin.appointments.index'));
        $response->assertOk()
            ->assertSee('APPOINTMENTS')
            ->assertSee('+ Walk-in')
            ->assertSee('STATUS')
            ->assertSee('Pending')
            ->assertSee('Confirmed')
            ->assertSee('In Progress')
            ->assertSee('Completed');

        $staffResponse = $this->actingAs($staff)->get(route('admin.appointments.index'));
        $staffResponse->assertOk()
            ->assertSee('APPOINTMENTS')
            ->assertSee('+ Walk-in');
    }

    public function test_barber_only_sees_their_own_column_and_no_walk_in_button(): void
    {
        $barbers = Barber::query()->with('user')->where('is_active', true)->get();
        $this->assertGreaterThanOrEqual(2, $barbers->count());

        $firstBarber = $barbers->first();
        $secondBarber = $barbers->skip(1)->first();

        $response = $this->actingAs($firstBarber->user)->get(route('admin.appointments.index'));
        $response->assertOk()
            ->assertSee('APPOINTMENTS')
            ->assertSee($firstBarber->user->name)
            ->assertDontSee($secondBarber->user->name)
            ->assertDontSee('+ Walk-in');
    }

    public function test_board_renders_breaks_and_appointments(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();

        // Ryan has a seeded break from 10:00 to 11:00
        $response = $this->actingAs($admin)->get(route('admin.appointments.index', [
            'date' => today()->toDateString(),
        ]));

        $response->assertOk()
            ->assertSee('BREAK');
    }

    public function test_status_filter_on_appointments_board(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();

        $response = $this->actingAs($admin)->get(route('admin.appointments.index', [
            'status' => 'pending',
            'date' => today()->toDateString(),
        ]));

        $response->assertOk()
            ->assertSee('Clear filter');
    }

    public function test_admin_and_staff_can_book_walk_in(): void
    {
        $staff = User::factory()->staff()->create();
        $barber = Barber::query()->where('is_active', true)->firstOrFail();
        $service = Service::query()->where('is_active', true)->firstOrFail();

        // Pick tomorrow or a valid horizon date
        $date = today()->addDay()->toDateString();

        $response = $this->actingAs($staff)->post(route('admin.appointments.store'), [
            'walk_in_name' => 'Walk-in Customer A',
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'appointment_date' => $date,
            'start_time' => '14:00',
            'notes' => 'First walk-in today',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('appointments', [
            'walk_in_name' => 'Walk-in Customer A',
            'barber_id' => $barber->id,
            'source' => AppointmentSource::WalkIn->value,
            'status' => AppointmentStatus::Pending->value,
        ]);
    }

    public function test_barber_cannot_book_walk_in(): void
    {
        $barber = Barber::query()->where('is_active', true)->firstOrFail();
        $service = Service::query()->where('is_active', true)->firstOrFail();
        $date = today()->addDay()->toDateString();

        $response = $this->actingAs($barber->user)->post(route('admin.appointments.store'), [
            'walk_in_name' => 'Barber Attempt Walk-in',
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'appointment_date' => $date,
            'start_time' => '14:00',
        ]);

        $response->assertForbidden();
    }

    public function test_walk_in_validation_rejects_unavailable_slot(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $barber = Barber::query()->where('is_active', true)->firstOrFail();
        $service = Service::query()->where('is_active', true)->firstOrFail();
        $date = today()->addDay()->toDateString();

        // First booking succeeds
        $this->actingAs($admin)->post(route('admin.appointments.store'), [
            'walk_in_name' => 'First Customer',
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'appointment_date' => $date,
            'start_time' => '15:00',
        ])->assertSessionHas('success');

        // Second booking at the same slot fails
        $response = $this->actingAs($admin)->post(route('admin.appointments.store'), [
            'walk_in_name' => 'Second Customer',
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'appointment_date' => $date,
            'start_time' => '15:00',
        ]);

        $response->assertSessionHasErrors('start_time');
    }

    public function test_online_pending_can_transition_to_confirmed_or_cancelled(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $appointment = Appointment::query()
            ->where('source', AppointmentSource::Online)
            ->where('status', AppointmentStatus::Pending)
            ->first();

        if (! $appointment) {
            $customer = User::query()->where('role', UserRole::Customer)->firstOrFail();
            $barber = Barber::query()->firstOrFail();
            $service = Service::query()->firstOrFail();
            $appointment = Appointment::query()->create([
                'customer_id' => $customer->id,
                'barber_id' => $barber->id,
                'appointment_date' => today()->addDays(2),
                'start_time' => '16:00',
                'end_time' => '16:30',
                'source' => AppointmentSource::Online,
                'status' => AppointmentStatus::Pending,
            ]);
            $appointment->services()->attach($service->id, ['price' => $service->price]);
        }

        // Online pending cannot move directly to in_progress
        $invalidResp = $this->actingAs($admin)->patch(route('admin.appointments.status', $appointment), [
            'status' => AppointmentStatus::InProgress->value,
        ]);
        $invalidResp->assertSessionHas('error');

        // Online pending CAN transition to confirmed
        $this->actingAs($admin)->patch(route('admin.appointments.status', $appointment), [
            'status' => AppointmentStatus::Confirmed->value,
        ])->assertSessionHas('success');

        $this->assertEquals(AppointmentStatus::Confirmed, $appointment->fresh()->status);
    }

    public function test_walk_in_pending_can_transition_to_in_progress_directly(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $barber = Barber::query()->firstOrFail();
        $service = Service::query()->firstOrFail();

        $walkIn = Appointment::query()->create([
            'walk_in_name' => 'Fast Walk-in',
            'barber_id' => $barber->id,
            'appointment_date' => today()->addDays(2),
            'start_time' => '17:00',
            'end_time' => '17:30',
            'source' => AppointmentSource::WalkIn,
            'status' => AppointmentStatus::Pending,
        ]);
        $walkIn->services()->attach($service->id, ['price' => $service->price]);

        $this->actingAs($admin)->patch(route('admin.appointments.status', $walkIn), [
            'status' => AppointmentStatus::InProgress->value,
        ])->assertSessionHas('success');

        $this->assertEquals(AppointmentStatus::InProgress, $walkIn->fresh()->status);
    }

    public function test_confirmed_can_transition_to_in_progress_cancelled_or_no_show(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $appointment = Appointment::query()
            ->where('status', AppointmentStatus::Confirmed)
            ->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.appointments.status', $appointment), [
            'status' => AppointmentStatus::InProgress->value,
        ])->assertSessionHas('success');

        $this->assertEquals(AppointmentStatus::InProgress, $appointment->fresh()->status);
    }

    public function test_in_progress_cannot_transition_directly_to_completed(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $appointment = Appointment::query()
            ->where('status', AppointmentStatus::InProgress)
            ->firstOrFail();

        $response = $this->actingAs($admin)->patch(route('admin.appointments.status', $appointment), [
            'status' => AppointmentStatus::Completed->value,
        ]);

        $response->assertSessionHas('error');
        $this->assertEquals(AppointmentStatus::InProgress, $appointment->fresh()->status);
    }

    public function test_barber_can_only_move_their_own_appointment_to_in_progress(): void
    {
        $barbers = Barber::query()->with('user')->get();
        $barber1 = $barbers->first();
        $barber2 = $barbers->skip(1)->first();

        $appointment1 = Appointment::query()
            ->where('barber_id', $barber1->id)
            ->where('status', AppointmentStatus::Confirmed)
            ->firstOrFail();

        $appointment2 = Appointment::query()
            ->where('barber_id', $barber2->id)
            ->where('status', AppointmentStatus::Confirmed)
            ->firstOrFail();

        // Barber 1 cannot touch Barber 2's appointment
        $this->actingAs($barber1->user)->patch(route('admin.appointments.status', $appointment2), [
            'status' => AppointmentStatus::InProgress->value,
        ])->assertForbidden();

        // Barber 1 cannot cancel even their own appointment
        $this->actingAs($barber1->user)->patch(route('admin.appointments.status', $appointment1), [
            'status' => AppointmentStatus::Cancelled->value,
        ])->assertForbidden();

        // Barber 1 CAN move their own appointment to in_progress
        $this->actingAs($barber1->user)->patch(route('admin.appointments.status', $appointment1), [
            'status' => AppointmentStatus::InProgress->value,
        ])->assertSessionHas('success');

        $this->assertEquals(AppointmentStatus::InProgress, $appointment1->fresh()->status);
    }

    public function test_status_transitions_write_audit_log(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $appointment = Appointment::query()
            ->where('status', AppointmentStatus::Confirmed)
            ->firstOrFail();

        $initialLogsCount = AuditLog::query()->where('action', 'appointment.status_changed')->count();

        $this->actingAs($admin)->patch(route('admin.appointments.status', $appointment), [
            'status' => AppointmentStatus::InProgress->value,
        ]);

        $newCount = AuditLog::query()->where('action', 'appointment.status_changed')->count();
        $this->assertEquals($initialLogsCount + 1, $newCount);

        $lastLog = AuditLog::query()->where('action', 'appointment.status_changed')->latest('id')->first();
        $this->assertEquals($appointment->id, $lastLog->details['appointment_id']);
        $this->assertEquals(AppointmentStatus::Confirmed->value, $lastLog->details['from']);
        $this->assertEquals(AppointmentStatus::InProgress->value, $lastLog->details['to']);
        $this->assertEquals($admin->id, $lastLog->user_id);
    }

    public function test_fullcalendar_events_endpoint(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $barber = Barber::query()->firstOrFail();

        $response = $this->actingAs($admin)->getJson(route('admin.appointments.events', [
            'start' => today()->startOfWeek()->toDateString(),
            'end' => today()->endOfWeek()->toDateString(),
            'barber' => $barber->id,
        ]));

        $response->assertOk()
            ->assertJsonStructure([
                '*' => [
                    'id',
                    'title',
                    'start',
                    'end',
                    'backgroundColor',
                    'textColor',
                    'borderColor',
                ],
            ]);
    }
}
