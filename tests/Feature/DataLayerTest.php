<?php

namespace Tests\Feature;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Barber;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DataLayerTest extends TestCase
{
    use RefreshDatabase;

    public function test_appointment_relationships_lock_the_booked_price(): void
    {
        $customer = User::factory()->create(['name' => 'Juan Santos']);
        $barberUser = User::factory()->barber()->create(['name' => 'Mark']);
        $barber = Barber::factory()->for($barberUser)->create(['commission_rate' => 40]);
        $service = Service::factory()->create([
            'name' => 'Regular Haircut',
            'price' => 150,
            'duration_minutes' => 30,
        ]);

        $appointment = Appointment::factory()
            ->for($customer, 'customer')
            ->for($barber)
            ->create([
                'appointment_date' => today()->toDateString(),
                'start_time' => '09:00:00',
                'end_time' => '09:30:00',
                'status' => AppointmentStatus::Confirmed,
                'source' => AppointmentSource::Online,
            ]);

        $appointment->services()->attach($service, ['price' => $service->price]);

        $fresh = $appointment->fresh(['customer', 'barber.user', 'services', 'lines']);

        $this->assertTrue($fresh->customer->is($customer));
        $this->assertTrue($fresh->barber->is($barber));
        $this->assertTrue($fresh->barber->user->is($barberUser));
        $this->assertSame(AppointmentStatus::Confirmed, $fresh->status);
        $this->assertSame(AppointmentSource::Online, $fresh->source);
        $this->assertSame('Juan Santos', $fresh->customerName());
        $this->assertSame('Regular Haircut', $fresh->serviceNames());
        $this->assertSame('150.00', $fresh->services->first()->pivot->price);
        $this->assertSame('150.00', $fresh->lines->first()->price);
    }

    public function test_payment_money_and_method_are_cast(): void
    {
        $appointment = Appointment::factory()->inProgress()->create();
        $staff = User::factory()->staff()->create();

        $payment = Payment::factory()->create([
            'appointment_id' => $appointment->id,
            'amount' => 230,
            'discount' => 30,
            'commission_amount' => 80,
            'method' => PaymentMethod::Gcash,
            'reference_no' => 'GC-12345678',
            'recorded_by' => $staff->id,
        ]);

        $fresh = $payment->fresh(['appointment', 'recordedBy']);

        $this->assertSame(PaymentMethod::Gcash, $fresh->method);
        $this->assertSame('230.00', $fresh->amount);
        $this->assertSame('30.00', $fresh->discount);
        $this->assertSame('80.00', $fresh->commission_amount);
        $this->assertTrue($fresh->appointment->is($appointment));
        $this->assertTrue($fresh->recordedBy->is($staff));
    }

    public function test_settings_are_typed_and_audit_details_are_json(): void
    {
        Setting::set('slot_minutes', 30);
        Setting::set('auto_confirm', '0');
        Setting::set('shop_name', 'BarberSync');

        $this->assertSame(30, Setting::integer('slot_minutes'));
        $this->assertFalse(Setting::boolean('auto_confirm'));
        $this->assertSame('BarberSync', Setting::get('shop_name'));
        $this->assertSame('fallback', Setting::get('missing', 'fallback'));

        $log = AuditLog::factory()->create([
            'details' => [
                'from' => 'pending',
                'to' => 'confirmed',
            ],
        ]);

        $this->assertSame('pending', $log->fresh()->details['from']);
        $this->assertNotNull($log->fresh()->created_at);
    }

    public function test_low_stock_products_are_flagged(): void
    {
        $product = Product::factory()->lowStock()->create([
            'stock_qty' => 2,
            'reorder_level' => 5,
        ]);

        $this->assertTrue($product->isLowStock());
    }

    public function test_postgres_blocks_overlapping_appointments(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('The exclusion constraint is only available on PostgreSQL.');
        }

        $constraint = DB::selectOne("SELECT 1 FROM pg_constraint WHERE conname = 'appointments_no_overlap'");

        $this->assertNotNull($constraint, 'The appointments_no_overlap constraint is missing.');

        $barber = Barber::factory()->create();
        $otherBarber = Barber::factory()->create();
        $date = today()->toDateString();

        Appointment::factory()->for($barber)->confirmed()->create([
            'appointment_date' => $date,
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
        ]);

        // Touching slots do not overlap.
        Appointment::factory()->for($barber)->confirmed()->create([
            'appointment_date' => $date,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
        ]);

        // A different barber can work at the same time.
        Appointment::factory()->for($otherBarber)->confirmed()->create([
            'appointment_date' => $date,
            'start_time' => '09:30:00',
            'end_time' => '10:30:00',
        ]);

        // Cancelled and no-show rows release the time.
        Appointment::factory()->for($barber)->cancelled()->create([
            'appointment_date' => $date,
            'start_time' => '09:15:00',
            'end_time' => '09:45:00',
        ]);

        Appointment::factory()->for($barber)->noShow()->create([
            'appointment_date' => $date,
            'start_time' => '09:15:00',
            'end_time' => '09:45:00',
        ]);

        try {
            Appointment::factory()->for($barber)->confirmed()->create([
                'appointment_date' => $date,
                'start_time' => '09:30:00',
                'end_time' => '10:30:00',
            ]);

            $this->fail('PostgreSQL accepted an overlapping appointment.');
        } catch (QueryException $exception) {
            $this->assertSame('23P01', $exception->errorInfo[0] ?? null);
        }
    }
}
