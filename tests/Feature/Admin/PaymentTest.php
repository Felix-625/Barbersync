<?php

namespace Tests\Feature\Admin;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Barber;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_and_staff_can_open_payments_index(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $staff = User::factory()->staff()->create();

        $this->actingAs($admin)
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('PAYMENTS')
            ->assertSee('Total Revenue')
            ->assertSee('Receipt No');

        $this->actingAs($staff)
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('PAYMENTS');
    }

    public function test_barbers_and_customers_cannot_access_payments(): void
    {
        $barber = Barber::query()->firstOrFail()->user;
        $customer = User::query()->where('role', UserRole::Customer)->firstOrFail();

        $this->actingAs($barber)->get(route('admin.payments.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.payments.index'))->assertForbidden();
    }

    public function test_payment_checkout_screen_renders_for_in_progress_appointment(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $inProgress = Appointment::query()
            ->where('status', AppointmentStatus::InProgress)
            ->firstOrFail();

        $response = $this->actingAs($admin)->get(route('admin.payments.create', [
            'appointment_id' => $inProgress->id,
        ]));

        $response->assertOk()
            ->assertSee('RECORD PAYMENT')
            ->assertSee('RECEIPT PREVIEW')
            ->assertSee('BARBERSYNC')
            ->assertSee('SAVE & PRINT RECEIPT')
            ->assertSee($inProgress->customerName())
            ->assertSee($inProgress->barber->user->name);
    }

    public function test_payment_can_only_be_recorded_for_in_progress_appointments(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $confirmed = Appointment::query()
            ->where('status', AppointmentStatus::Confirmed)
            ->firstOrFail();

        $response = $this->actingAs($admin)->post(route('admin.payments.store'), [
            'appointment_id' => $confirmed->id,
            'method' => 'cash',
            'discount' => 0,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('payments', [
            'appointment_id' => $confirmed->id,
        ]);
    }

    public function test_staff_can_record_cash_payment_and_appointment_becomes_completed(): void
    {
        $staff = User::factory()->staff()->create();
        $inProgress = Appointment::query()
            ->where('status', AppointmentStatus::InProgress)
            ->firstOrFail();

        $servicePrice = (float) $inProgress->services->sum('pivot.price');
        $commissionRate = (float) $inProgress->barber->commission_rate;
        $expectedCommission = round(($servicePrice * $commissionRate) / 100, 2);

        $response = $this->actingAs($staff)->post(route('admin.payments.store'), [
            'appointment_id' => $inProgress->id,
            'method' => 'cash',
            'discount' => 0,
        ]);

        $payment = Payment::query()->where('appointment_id', $inProgress->id)->firstOrFail();

        $response->assertRedirect(route('admin.payments.print', $payment));

        $this->assertEquals(AppointmentStatus::Completed, $inProgress->fresh()->status);
        $this->assertEquals($servicePrice, (float) $payment->amount);
        $this->assertEquals(0, (float) $payment->discount);
        $this->assertEquals(PaymentMethod::Cash, $payment->method);
        $this->assertEquals($expectedCommission, (float) $payment->commission_amount);
        $this->assertEquals($staff->id, $payment->recorded_by);
        $this->assertMatchesRegularExpression('/^BS-\d{8}-\d{4}$/', $payment->receipt_no);
    }

    public function test_extra_services_can_be_added_at_checkout(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $inProgress = Appointment::query()
            ->where('status', AppointmentStatus::InProgress)
            ->firstOrFail();

        $initialSubtotal = (float) $inProgress->services->sum('pivot.price');

        // Pick an extra service not currently on the appointment
        $extraService = Service::query()
            ->whereNotIn('id', $inProgress->services->pluck('id'))
            ->where('is_active', true)
            ->firstOrFail();

        $expectedTotal = $initialSubtotal + (float) $extraService->price;

        $response = $this->actingAs($admin)->post(route('admin.payments.store'), [
            'appointment_id' => $inProgress->id,
            'method' => 'card',
            'discount' => 0,
            'extra_services' => [$extraService->id],
        ]);

        $payment = Payment::query()->where('appointment_id', $inProgress->id)->firstOrFail();
        $response->assertRedirect(route('admin.payments.print', $payment));

        $this->assertEquals($expectedTotal, (float) $payment->amount);
        $this->assertTrue($inProgress->fresh()->services->contains('id', $extraService->id));
    }

    public function test_discount_math_and_validation(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $inProgress = Appointment::query()
            ->where('status', AppointmentStatus::InProgress)
            ->firstOrFail();

        $subtotal = (float) $inProgress->services->sum('pivot.price');

        // Discount exceeding subtotal fails
        $failResponse = $this->actingAs($admin)->post(route('admin.payments.store'), [
            'appointment_id' => $inProgress->id,
            'method' => 'cash',
            'discount' => $subtotal + 100,
        ]);
        $failResponse->assertSessionHasErrors('discount');

        // Valid discount succeeds: total = subtotal - discount
        $discount = 50.00;
        $expectedTotal = $subtotal - $discount;
        $expectedCommission = round(($expectedTotal * (float) $inProgress->barber->commission_rate) / 100, 2);

        $response = $this->actingAs($admin)->post(route('admin.payments.store'), [
            'appointment_id' => $inProgress->id,
            'method' => 'cash',
            'discount' => $discount,
        ]);

        $payment = Payment::query()->where('appointment_id', $inProgress->id)->firstOrFail();
        $response->assertRedirect(route('admin.payments.print', $payment));

        $this->assertEquals($expectedTotal, (float) $payment->amount);
        $this->assertEquals($discount, (float) $payment->discount);
        $this->assertEquals($expectedCommission, (float) $payment->commission_amount);
    }

    public function test_gcash_requires_reference_number(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $inProgress = Appointment::query()
            ->where('status', AppointmentStatus::InProgress)
            ->firstOrFail();

        // GCash without reference fails validation
        $response = $this->actingAs($admin)->post(route('admin.payments.store'), [
            'appointment_id' => $inProgress->id,
            'method' => 'gcash',
            'discount' => 0,
            'reference_no' => '',
        ]);
        $response->assertSessionHasErrors('reference_no');

        // GCash with reference succeeds
        $successResponse = $this->actingAs($admin)->post(route('admin.payments.store'), [
            'appointment_id' => $inProgress->id,
            'method' => 'gcash',
            'discount' => 0,
            'reference_no' => 'GCASH-987654321',
        ]);

        $payment = Payment::query()->where('appointment_id', $inProgress->id)->firstOrFail();
        $successResponse->assertRedirect(route('admin.payments.print', $payment));
        $this->assertEquals('GCASH-987654321', $payment->reference_no);
    }

    public function test_receipt_number_increments_sequentially(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $barber = Barber::query()->firstOrFail();
        $service = Service::query()->firstOrFail();

        // Create two in-progress appointments
        $appt1 = Appointment::query()->create([
            'walk_in_name' => 'Client One',
            'barber_id' => $barber->id,
            'appointment_date' => today(),
            'start_time' => '13:00',
            'end_time' => '13:30',
            'source' => AppointmentSource::WalkIn,
            'status' => AppointmentStatus::InProgress,
        ]);
        $appt1->services()->attach($service->id, ['price' => 150]);

        $appt2 = Appointment::query()->create([
            'walk_in_name' => 'Client Two',
            'barber_id' => $barber->id,
            'appointment_date' => today(),
            'start_time' => '13:30',
            'end_time' => '14:00',
            'source' => AppointmentSource::WalkIn,
            'status' => AppointmentStatus::InProgress,
        ]);
        $appt2->services()->attach($service->id, ['price' => 150]);

        $this->actingAs($admin)->post(route('admin.payments.store'), [
            'appointment_id' => $appt1->id,
            'method' => 'cash',
            'discount' => 0,
        ]);

        $this->actingAs($admin)->post(route('admin.payments.store'), [
            'appointment_id' => $appt2->id,
            'method' => 'cash',
            'discount' => 0,
        ]);

        $p1 = Payment::query()->where('appointment_id', $appt1->id)->firstOrFail();
        $p2 = Payment::query()->where('appointment_id', $appt2->id)->firstOrFail();

        $seq1 = (int) substr($p1->receipt_no, -4);
        $seq2 = (int) substr($p2->receipt_no, -4);

        $this->assertEquals($seq1 + 1, $seq2);
    }

    public function test_saving_payment_writes_audit_log(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $inProgress = Appointment::query()
            ->where('status', AppointmentStatus::InProgress)
            ->firstOrFail();

        $initialLogs = AuditLog::query()->where('action', 'payment.recorded')->count();

        $this->actingAs($admin)->post(route('admin.payments.store'), [
            'appointment_id' => $inProgress->id,
            'method' => 'cash',
            'discount' => 0,
        ]);

        $this->assertEquals($initialLogs + 1, AuditLog::query()->where('action', 'payment.recorded')->count());

        $log = AuditLog::query()->where('action', 'payment.recorded')->latest('id')->first();
        $this->assertEquals($inProgress->id, $log->details['appointment_id']);
        $this->assertEquals($admin->id, $log->user_id);
    }

    public function test_printable_receipt_page_renders_official_receipt(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $payment = Payment::query()->with('appointment')->firstOrFail();

        $response = $this->actingAs($admin)->get(route('admin.payments.print', $payment));

        $response->assertOk()
            ->assertSee('Official Receipt')
            ->assertSee('BARBERSYNC')
            ->assertSee($payment->receipt_no)
            ->assertSee($payment->appointment->customerName())
            ->assertSee('TOTAL PAID');
    }
}
