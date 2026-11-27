<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\InvalidTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePaymentRequest;
use App\Models\Appointment;
use App\Models\Payment;
use App\Models\Service;
use App\Services\PaymentService;
use App\Support\Money;
use App\Support\Time;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    /**
     * Display a listing of completed payments and active checkouts.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Payment::class);

        $query = Payment::query()
            ->with(['appointment.services', 'appointment.customer', 'appointment.barber.user', 'recordedBy'])
            ->latest('paid_at');

        // Search by receipt no, customer name, barber name, or reference no
        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('receipt_no', 'ilike', "%{$search}%")
                    ->orWhere('reference_no', 'ilike', "%{$search}%")
                    ->orWhereHas('appointment', function ($apptQ) use ($search) {
                        $apptQ->where('walk_in_name', 'ilike', "%{$search}%")
                            ->orWhereHas('customer', fn ($custQ) => $custQ->where('name', 'ilike', "%{$search}%"))
                            ->orWhereHas('barber.user', fn ($barberQ) => $barberQ->where('name', 'ilike', "%{$search}%"));
                    });
            });
        }

        // Method filter
        if ($method = $request->query('method')) {
            $query->where('method', $method);
        }

        // Date filter
        if ($date = $request->query('date')) {
            $query->whereDate('paid_at', $date);
        }

        $payments = $query->paginate(15)->withQueryString();

        // Summary stats
        $totalAmount = (float) Payment::query()->sum('amount');
        $totalCommission = (float) Payment::query()->sum('commission_amount');
        $paymentCount = Payment::query()->count();
        $averageTicket = $paymentCount > 0 ? $totalAmount / $paymentCount : 0;

        // In-progress appointments ready to be checked out
        $inProgressAppointments = Appointment::query()
            ->with(['customer', 'barber.user', 'services'])
            ->where('status', AppointmentStatus::InProgress)
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->get();

        return view('admin.payments.index', [
            'payments' => $payments,
            'totalAmount' => $totalAmount,
            'totalCommission' => $totalCommission,
            'paymentCount' => $paymentCount,
            'averageTicket' => $averageTicket,
            'inProgressAppointments' => $inProgressAppointments,
            'method' => $method,
            'search' => $search,
            'date' => $date,
        ]);
    }

    /**
     * Show the checkout / record payment screen matching payment.png.
     */
    public function create(Request $request, PaymentService $paymentService): View|RedirectResponse
    {
        $this->authorize('create', Payment::class);

        $appointmentId = $request->query('appointment_id');
        $appointment = null;

        if ($appointmentId) {
            $appointment = Appointment::query()
                ->with(['services', 'barber.user', 'customer'])
                ->find($appointmentId);
        }

        // Fallback to first in-progress appointment if none specified
        if (! $appointment) {
            $appointment = Appointment::query()
                ->with(['services', 'barber.user', 'customer'])
                ->where('status', AppointmentStatus::InProgress)
                ->first();
        }

        if (! $appointment) {
            return redirect()
                ->route('admin.appointments.index')
                ->with('error', 'There are no in-progress appointments ready for payment. Start an appointment first.');
        }

        if ($appointment->status !== AppointmentStatus::InProgress) {
            return redirect()
                ->route('admin.appointments.index')
                ->with('error', 'Only in-progress appointments can be checked out.');
        }

        if ($appointment->payment !== null) {
            return redirect()
                ->route('admin.payments.print', $appointment->payment)
                ->with('info', 'This appointment has already been paid.');
        }

        $activeServices = Service::query()
            ->active()
            ->orderBy('name')
            ->get();

        $previewReceiptNo = $paymentService->generateReceiptNumber();

        // Calculate initial subtotal from locked service prices
        $bookedServices = $appointment->services->map(fn (Service $service) => [
            'id' => $service->id,
            'name' => $service->name,
            'duration' => $service->duration_minutes,
            'price' => (float) $service->pivot->price,
            'is_booked' => true,
        ])->values()->all();

        return view('admin.payments.create', [
            'appointment' => $appointment,
            'activeServices' => $activeServices,
            'bookedServices' => $bookedServices,
            'previewReceiptNo' => $previewReceiptNo,
        ]);
    }

    /**
     * Save the payment, update status to completed, and redirect to printable receipt.
     */
    public function store(StorePaymentRequest $request, PaymentService $paymentService): RedirectResponse
    {
        $data = $request->validated();

        $appointment = Appointment::query()->findOrFail($data['appointment_id']);
        $method = PaymentMethod::from($data['method']);
        $discount = (float) $data['discount'];
        $referenceNo = $data['reference_no'] ?? null;
        $extraServiceIds = $data['extra_services'] ?? [];

        try {
            $payment = $paymentService->recordPayment(
                appointment: $appointment,
                method: $method,
                discount: $discount,
                referenceNo: $referenceNo,
                extraServiceIds: $extraServiceIds,
                recorder: $request->user(),
            );
        } catch (InvalidTransitionException|ValidationException $exception) {
            if ($exception instanceof ValidationException) {
                throw $exception;
            }

            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.payments.print', $payment)
            ->with('success', 'Payment recorded successfully. Receipt #' . $payment->receipt_no);
    }

    /**
     * View payment details.
     */
    public function show(Payment $payment): RedirectResponse
    {
        $this->authorize('view', $payment);

        return redirect()->route('admin.payments.print', $payment);
    }

    /**
     * Official printable receipt matching Official Receipt design.
     */
    public function printReceipt(Payment $payment): View
    {
        $this->authorize('print', $payment);

        $payment->load([
            'appointment.services',
            'appointment.customer',
            'appointment.barber.user',
            'recordedBy',
        ]);

        return view('admin.payments.print', [
            'payment' => $payment,
            'appointment' => $payment->appointment,
        ]);
    }
}
