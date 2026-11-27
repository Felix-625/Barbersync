<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\InvalidTransitionException;
use App\Models\Appointment;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        private readonly AppointmentWorkflow $workflow,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Record a payment for an in-progress appointment, lock in extra services,
     * calculate commission, generate receipt number, mark completed, and log audit.
     *
     * @param  array<int, int>  $extraServiceIds
     */
    public function recordPayment(
        Appointment $appointment,
        PaymentMethod $method,
        float $discount,
        ?string $referenceNo,
        array $extraServiceIds,
        User $recorder,
    ): Payment {
        return DB::transaction(function () use ($appointment, $method, $discount, $referenceNo, $extraServiceIds, $recorder): Payment {
            // Lock appointment row to prevent race conditions
            $appointment = Appointment::query()
                ->with(['barber', 'services'])
                ->lockForUpdate()
                ->findOrFail($appointment->id);

            if ($appointment->status !== AppointmentStatus::InProgress) {
                throw new InvalidTransitionException('Payments can only be recorded for appointments currently in progress.');
            }

            if ($appointment->payment !== null) {
                throw new InvalidTransitionException('This appointment has already been paid.');
            }

            // Attach extra services if any
            if (! empty($extraServiceIds)) {
                $extraServices = Service::query()
                    ->whereIn('id', $extraServiceIds)
                    ->where('is_active', true)
                    ->get();

                foreach ($extraServices as $extraService) {
                    $appointment->services()->attach($extraService->id, [
                        'price' => $extraService->price,
                    ]);
                }

                // Reload services relation
                $appointment->load('services');
            }

            // Subtotal is the sum of locked service prices
            $subtotal = (float) $appointment->services->sum(fn ($s) => (float) $s->pivot->price);

            if ($discount < 0) {
                throw ValidationException::withMessages(['discount' => 'Discount cannot be negative.']);
            }

            if ($discount > $subtotal) {
                throw ValidationException::withMessages(['discount' => 'Discount cannot exceed the subtotal.']);
            }

            $total = round(max(0, $subtotal - $discount), 2);

            if ($method === PaymentMethod::Gcash && empty(trim($referenceNo ?? ''))) {
                throw ValidationException::withMessages(['reference_no' => 'Reference number is required for GCash payments.']);
            }

            // Commission calculation: total * barber.commission_rate / 100 rounded to 2 decimals
            $commissionRate = (float) ($appointment->barber?->commission_rate ?? 0);
            $commissionAmount = round(($total * $commissionRate) / 100, 2);

            // Generate daily receipt number with database row lock
            $receiptNo = $this->generateReceiptNumber();

            $payment = Payment::query()->create([
                'appointment_id' => $appointment->id,
                'receipt_no' => $receiptNo,
                'amount' => $total,
                'discount' => $discount,
                'method' => $method->value,
                'reference_no' => $method === PaymentMethod::Gcash ? trim($referenceNo) : null,
                'commission_amount' => $commissionAmount,
                'recorded_by' => $recorder->id,
                'paid_at' => now(),
            ]);

            // Transition appointment to completed
            $this->workflow->markCompleted($appointment, $recorder);

            // Audit log payment creation
            $this->audit->log('payment.recorded', [
                'payment_id' => $payment->id,
                'receipt_no' => $payment->receipt_no,
                'appointment_id' => $appointment->id,
                'customer' => $appointment->customerName(),
                'barber' => $appointment->barber?->user?->name,
                'amount' => $payment->amount,
                'discount' => $payment->discount,
                'method' => $payment->method->value,
                'commission_amount' => $payment->commission_amount,
            ], $recorder);

            return $payment;
        });
    }

    /**
     * Generate daily sequential receipt number format: BS-YYYYMMDD-NNNN
     */
    public function generateReceiptNumber(?CarbonInterface $date = null): string
    {
        $date = $date ? Carbon::parse($date) : now();
        $datePrefix = $date->format('Ymd');
        $prefix = "BS-{$datePrefix}-";

        $latestReceipt = Payment::query()
            ->where('receipt_no', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByDesc('receipt_no')
            ->value('receipt_no');

        if ($latestReceipt && preg_match('/-(\d{4})$/', $latestReceipt, $matches)) {
            $seq = (int) $matches[1] + 1;
        } else {
            $seq = 1;
        }

        return sprintf('%s%04d', $prefix, $seq);
    }
}
