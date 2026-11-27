<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Receipt {{ $payment->receipt_no }} — BarberSync</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: white !important;
                padding: 0 !important;
            }
            .receipt-container {
                border: none !important;
                box-shadow: none !important;
                max-width: 100% !important;
                padding: 0 !important;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-paper py-8 px-4 font-sans text-ink">
    {{-- Top Action Toolbar (Hidden during print) --}}
    <div class="no-print mx-auto max-w-md mb-6 flex items-center justify-between">
        <a
            href="{{ route('admin.payments.index') }}"
            class="pill rounded-full border border-line bg-white px-5 py-2 text-xs font-semibold text-ink hover:bg-neutral-50 transition shadow-xs"
        >
            &larr; Back to Payments
        </a>

        <div class="flex items-center gap-2">
            <a
                href="{{ route('admin.appointments.index') }}"
                class="pill rounded-full border border-line bg-white px-4 py-2 text-xs font-semibold text-muted hover:text-ink transition shadow-xs"
            >
                Board
            </a>
            <button
                type="button"
                onclick="window.print()"
                class="pill rounded-full border border-ink bg-ink px-6 py-2 text-xs font-semibold tracking-wider text-white hover:bg-neutral-800 transition shadow-xs cursor-pointer"
            >
                PRINT RECEIPT
            </button>
        </div>
    </div>

    @if (session('success'))
        <div class="no-print mx-auto max-w-md mb-4 rounded-xl border border-line bg-ivory p-4 text-xs font-semibold text-ink text-center">
            {{ session('success') }}
        </div>
    @endif

    {{-- Printable Receipt Card --}}
    <main class="receipt-container mx-auto max-w-md rounded-2xl bg-white border border-line p-8 shadow-sm">
        {{-- Shop Header --}}
        <div class="text-center">
            <h1 class="font-display text-4xl tracking-wider uppercase text-ink">
                BARBERSYNC
            </h1>
            <p class="text-xs font-medium tracking-wide text-muted uppercase mt-1">Official Receipt</p>
            <p class="text-[11px] text-muted/80 mt-0.5">Fresh Cuts. Zero Wait.</p>
        </div>

        <hr class="border-t border-line my-5">

        {{-- Transaction Metadata --}}
        <div class="space-y-2 text-xs">
            <div class="flex justify-between">
                <span class="text-muted">Receipt no.</span>
                <span class="font-bold text-ink font-mono">{{ $payment->receipt_no }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-muted">Date &amp; Time</span>
                <span class="font-medium text-ink">{{ $payment->paid_at->format('M j, Y · g:i A') }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-muted">Customer</span>
                <span class="font-bold text-ink">{{ $appointment->customerName() }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-muted">Barber</span>
                <span class="font-semibold text-ink">{{ $appointment->barber?->user?->name ?? 'Barber' }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-muted">Payment Method</span>
                <span class="font-semibold text-ink uppercase tracking-wide">{{ $payment->method->label() }}</span>
            </div>
            @if ($payment->reference_no)
                <div class="flex justify-between text-[11px] text-muted">
                    <span>Reference No.</span>
                    <span class="font-mono text-ink">{{ $payment->reference_no }}</span>
                </div>
            @endif
            <div class="flex justify-between text-[11px] text-muted">
                <span>Cashier / Staff</span>
                <span>{{ $payment->recordedBy->name }}</span>
            </div>
        </div>

        <hr class="border-t border-line my-5">

        {{-- Line Items --}}
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-muted mb-2">SERVICES RENDERED</p>
            <div class="space-y-2 text-xs">
                @foreach ($appointment->services as $service)
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="font-medium text-ink">{{ $service->name }}</p>
                            <p class="text-[10px] text-muted">{{ $service->duration_minutes }} mins</p>
                        </div>
                        <span class="font-semibold text-ink font-display text-base">
                            {{ \App\Support\Money::format($service->pivot->price) }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        <hr class="border-t border-line my-5">

        {{-- Totals --}}
        <div class="space-y-2 text-xs">
            @php
                $subtotal = (float) $appointment->services->sum('pivot.price');
            @endphp
            <div class="flex justify-between text-muted">
                <span>Subtotal</span>
                <span class="font-medium text-ink">{{ \App\Support\Money::format($subtotal) }}</span>
            </div>

            @if ((float) $payment->discount > 0)
                <div class="flex justify-between text-muted">
                    <span>Discount</span>
                    <span class="font-medium text-ink">-{{ \App\Support\Money::format($payment->discount) }}</span>
                </div>
            @endif

            <div class="flex items-end justify-between pt-2 border-t border-line">
                <span class="text-xs font-bold uppercase tracking-[0.14em] text-muted">TOTAL PAID</span>
                <span class="font-display text-3xl font-bold tracking-tight text-ink">
                    {{ \App\Support\Money::format($payment->amount) }}
                </span>
            </div>
        </div>

        <hr class="border-t border-line my-6">

        {{-- Footer --}}
        <div class="text-center space-y-1">
            <p class="text-xs font-semibold text-ink">Thank you! See you again.</p>
            <p class="text-[10px] text-muted">Please keep this receipt for your reference.</p>
        </div>
    </main>

    <script>
        window.addEventListener('DOMContentLoaded', () => {
            // Automatically open print dialog if not already printed
            setTimeout(() => {
                window.print();
            }, 300);
        });
    </script>
</body>
</html>
