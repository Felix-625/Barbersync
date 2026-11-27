<?php

namespace Database\Seeders;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

class AppointmentSeeder extends Seeder
{
    /**
     * Seed today's board exactly as it appears in the prototype.
     */
    public function run(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $today = today();

        $barbers = Barber::query()
            ->with('user')
            ->get()
            ->keyBy(fn (Barber $barber) => $barber->user->name);

        $services = Service::query()->get()->keyBy('name');
        $customers = User::query()
            ->where('role', 'customer')
            ->get()
            ->keyBy('name');

        $appointments = [
            ['barber' => 'Mark', 'customer' => 'Juan Santos', 'service' => 'Regular Haircut', 'start' => '09:00:00', 'end' => '09:30:00', 'status' => AppointmentStatus::Completed],
            ['barber' => 'Mark', 'customer' => 'A. Reyes', 'service' => 'Shave', 'start' => '10:00:00', 'end' => '10:20:00', 'status' => AppointmentStatus::Confirmed],
            ['barber' => 'Mark', 'customer' => 'P. Lim', 'service' => 'Regular Haircut', 'start' => '11:30:00', 'end' => '12:00:00', 'status' => AppointmentStatus::Confirmed],
            ['barber' => 'Leo', 'customer' => 'R. Cruz', 'service' => 'Hair + Beard', 'start' => '09:30:00', 'end' => '10:30:00', 'status' => AppointmentStatus::InProgress],
            ['barber' => 'Leo', 'customer' => null, 'walk_in_name' => 'Walk-in', 'service' => 'Regular Haircut', 'start' => '10:30:00', 'end' => '11:00:00', 'status' => AppointmentStatus::Pending, 'source' => AppointmentSource::WalkIn],
            ['barber' => 'Leo', 'customer' => 'K. Ramos', 'service' => 'Regular Haircut', 'start' => '12:00:00', 'end' => '12:30:00', 'status' => AppointmentStatus::Confirmed],
            ['barber' => 'Ryan', 'customer' => 'R. Dela Cruz', 'service' => 'Regular Haircut', 'start' => '09:00:00', 'end' => '09:30:00', 'status' => AppointmentStatus::Completed],
            ['barber' => 'Ryan', 'customer' => 'M. Garcia', 'service' => 'Beard Trim', 'start' => '11:00:00', 'end' => '11:20:00', 'status' => AppointmentStatus::Confirmed],
            ['barber' => 'Ryan', 'customer' => 'D. Tan', 'service' => 'Hair Color', 'start' => '11:30:00', 'end' => '13:00:00', 'status' => AppointmentStatus::Pending],
        ];

        $paymentSequence = 0;

        foreach ($appointments as $data) {
            $barber = $barbers[$data['barber']];
            $service = $services[$data['service']];
            $customer = $data['customer'] === null ? null : $customers[$data['customer']];

            $appointment = Appointment::query()
                ->where('barber_id', $barber->id)
                ->whereDate('appointment_date', $today)
                ->where('start_time', $data['start'])
                ->first();

            $attributes = [
                'customer_id' => $customer?->id,
                'walk_in_name' => $data['walk_in_name'] ?? null,
                'end_time' => $data['end'],
                'status' => $data['status'],
                'source' => $data['source'] ?? AppointmentSource::Online,
                'notes' => null,
            ];

            if ($appointment === null) {
                $appointment = Appointment::create($attributes + [
                    'barber_id' => $barber->id,
                    'appointment_date' => $today->toDateString(),
                    'start_time' => $data['start'],
                ]);
            } else {
                $appointment->update($attributes);
            }

            $appointment->lines()->delete();
            $appointment->services()->attach($service->id, ['price' => $service->price]);

            if ($data['status'] !== AppointmentStatus::Completed) {
                continue;
            }

            $paymentSequence++;

            Payment::updateOrCreate(
                ['appointment_id' => $appointment->id],
                [
                    'receipt_no' => 'BS-'.$today->format('Ymd').'-'.str_pad((string) $paymentSequence, 4, '0', STR_PAD_LEFT),
                    'amount' => $service->price,
                    'discount' => 0,
                    'method' => PaymentMethod::Cash,
                    'reference_no' => null,
                    'commission_amount' => round((float) $service->price * ((float) $barber->commission_rate / 100), 2),
                    'recorded_by' => $admin->id,
                    'paid_at' => $today->copy()->setTimeFromTimeString($data['end']),
                ],
            );
        }
    }
}
