<x-layouts.admin
    title="RECORD PAYMENT"
    subtitle="Complete the service, record the payment and issue a digital receipt"
>
    <x-slot name="actions">
        <span class="inline-flex items-center rounded-full border border-ink/20 bg-ivory px-4 py-2 text-xs font-semibold tracking-wider text-ink">
            Appointment · In Progress
        </span>
    </x-slot>

    @php
        $customerName = $appointment->customerName();
        $barberName = $appointment->barber?->user?->name ?? 'Barber';
        $currentDate = now()->format('M j, Y · g:i A');
    @endphp

    <div
        x-data="paymentCheckout({
            services: @js($bookedServices),
            allActiveServices: @js($activeServices),
            receiptNo: @js($previewReceiptNo),
            customerName: @js($customerName),
            barberName: @js($barberName),
            currentDateTime: @js($currentDate),
            oldDiscount: @js(old('discount', 0)),
            oldMethod: @js(old('method', 'cash')),
            oldReferenceNo: @js(old('reference_no', '')),
        })"
        class="grid gap-6 xl:grid-cols-[1.6fr_1fr] items-start"
    >
        {{-- LEFT CARD: Payment Form --}}
        <div class="card rounded-2xl bg-white p-6 sm:p-8 border border-line shadow-sm">
            <form method="POST" action="{{ route('admin.payments.store') }}" class="space-y-6">
                @csrf
                <input type="hidden" name="appointment_id" value="{{ $appointment->id }}">

                {{-- Customer & Barber Readonly row --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-semibold uppercase tracking-[0.14em] text-muted mb-1.5">
                            CUSTOMER
                        </label>
                        <div class="field h-11 w-full bg-paper border border-line rounded-xl px-4 flex items-center justify-between text-sm font-semibold text-ink select-none">
                            <span class="truncate">{{ $customerName }}</span>
                            <svg class="h-4 w-4 text-muted shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold uppercase tracking-[0.14em] text-muted mb-1.5">
                            BARBER
                        </label>
                        <div class="field h-11 w-full bg-paper border border-line rounded-xl px-4 flex items-center justify-between text-sm font-semibold text-ink select-none">
                            <span class="truncate">{{ $barberName }}</span>
                            <svg class="h-4 w-4 text-muted shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </div>
                    </div>
                </div>

                {{-- Services Rendered --}}
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-[0.14em] text-muted mb-2">
                        SERVICES RENDERED
                    </label>

                    <div class="rounded-xl bg-paper border border-line p-4 space-y-2.5">
                        <template x-for="(service, idx) in renderedServices" :key="idx">
                            <div class="flex items-center justify-between py-1 border-b border-line/40 last:border-b-0">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-sm text-ink" x-text="service.name"></span>
                                    <span class="text-xs text-muted" x-text="service.duration + ' mins'"></span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="font-display text-lg tracking-tight text-ink" x-text="'₱' + formatMoney(service.price)"></span>
                                    <template x-if="!service.is_booked">
                                        <button
                                            type="button"
                                            @click="removeService(idx)"
                                            class="grid h-6 w-6 place-items-center rounded-full text-muted hover:text-red-600 hover:bg-red-50 transition"
                                            title="Remove added service"
                                        >
                                            ✕
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>

                        {{-- Hidden input fields for extra services --}}
                        <template x-for="(service, idx) in extraServices" :key="idx">
                            <input type="hidden" name="extra_services[]" :value="service.id">
                        </template>
                    </div>

                    {{-- Add Service Trigger and Dropdown --}}
                    <div class="mt-3 relative" x-data="{ open: false }">
                        <button
                            type="button"
                            @click="open = !open"
                            class="pill rounded-full border border-line bg-white px-5 py-2 text-xs font-semibold text-ink hover:bg-neutral-50 transition shadow-2xs"
                        >
                            + Add service
                        </button>

                        <div
                            x-cloak
                            x-show="open"
                            @click.away="open = false"
                            class="absolute left-0 top-full mt-2 w-72 rounded-2xl border border-line bg-white p-2 shadow-xl z-20"
                        >
                            <p class="px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-muted">Select extra service</p>
                            <div class="max-h-48 overflow-y-auto space-y-1">
                                <template x-for="s in availableActiveServices" :key="s.id">
                                    <button
                                        type="button"
                                        @click="addExtraService(s); open = false;"
                                        class="w-full text-left rounded-xl px-3 py-2 text-xs font-semibold text-ink hover:bg-ivory/50 flex items-center justify-between transition"
                                    >
                                        <span x-text="s.name"></span>
                                        <span class="text-muted" x-text="'₱' + formatMoney(s.price)"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Discount and Subtotal --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="discount" class="block text-[11px] font-semibold uppercase tracking-[0.14em] text-muted mb-1.5">
                            DISCOUNT (₱)
                        </label>
                        <input
                            type="number"
                            id="discount"
                            name="discount"
                            min="0"
                            step="any"
                            x-model.number="discount"
                            placeholder="0"
                            class="field h-11 w-full text-sm font-semibold text-ink"
                        >
                        @error('discount')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold uppercase tracking-[0.14em] text-muted mb-1.5">
                            SUBTOTAL
                        </label>
                        <div class="field h-11 w-full bg-ivory/60 border border-line/70 rounded-xl px-4 flex items-center font-display text-xl tracking-tight text-ink font-bold select-none">
                            <span x-text="'₱' + formatMoney(subtotal)"></span>
                        </div>
                    </div>
                </div>

                {{-- Payment Method Selection --}}
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-[0.14em] text-muted mb-2">
                        PAYMENT METHOD
                    </label>

                    <div class="grid grid-cols-3 gap-3">
                        {{-- Cash Option --}}
                        <label
                            @click="method = 'cash'"
                            :class="method === 'cash' ? 'bg-ink text-white border-ink shadow-xs' : 'bg-white text-ink border-line hover:border-ink/40'"
                            class="pill rounded-xl border px-4 py-3 flex items-center justify-center gap-2.5 cursor-pointer text-xs font-bold transition select-none"
                        >
                            <input type="radio" name="method" value="cash" x-model="method" class="sr-only">
                            <span
                                class="grid h-4 w-4 place-items-center rounded-full border"
                                :class="method === 'cash' ? 'border-white bg-white' : 'border-line bg-white'"
                            >
                                <span x-show="method === 'cash'" class="h-2 w-2 rounded-full bg-ink"></span>
                            </span>
                            <span>Cash</span>
                        </label>

                        {{-- GCash Option --}}
                        <label
                            @click="method = 'gcash'"
                            :class="method === 'gcash' ? 'bg-ink text-white border-ink shadow-xs' : 'bg-white text-ink border-line hover:border-ink/40'"
                            class="pill rounded-xl border px-4 py-3 flex items-center justify-center gap-2.5 cursor-pointer text-xs font-bold transition select-none"
                        >
                            <input type="radio" name="method" value="gcash" x-model="method" class="sr-only">
                            <span
                                class="grid h-4 w-4 place-items-center rounded-full border"
                                :class="method === 'gcash' ? 'border-white bg-white' : 'border-line bg-white'"
                            >
                                <span x-show="method === 'gcash'" class="h-2 w-2 rounded-full bg-ink"></span>
                            </span>
                            <span>GCash</span>
                        </label>

                        {{-- Card Option --}}
                        <label
                            @click="method = 'card'"
                            :class="method === 'card' ? 'bg-ink text-white border-ink shadow-xs' : 'bg-white text-ink border-line hover:border-ink/40'"
                            class="pill rounded-xl border px-4 py-3 flex items-center justify-center gap-2.5 cursor-pointer text-xs font-bold transition select-none"
                        >
                            <input type="radio" name="method" value="card" x-model="method" class="sr-only">
                            <span
                                class="grid h-4 w-4 place-items-center rounded-full border"
                                :class="method === 'card' ? 'border-white bg-white' : 'border-line bg-white'"
                            >
                                <span x-show="method === 'card'" class="h-2 w-2 rounded-full bg-ink"></span>
                            </span>
                            <span>Card</span>
                        </label>
                    </div>
                    @error('method')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- GCash Reference No (Conditional) --}}
                <div>
                    <label for="reference_no" class="block text-[11px] font-semibold uppercase tracking-[0.14em] text-muted mb-1.5">
                        REFERENCE NO. (IF GCASH)
                    </label>
                    <input
                        type="text"
                        id="reference_no"
                        name="reference_no"
                        x-model="referenceNo"
                        :disabled="method !== 'gcash'"
                        :required="method === 'gcash'"
                        :class="method === 'gcash' ? 'bg-white text-ink' : 'bg-paper/70 text-muted/60 cursor-not-allowed'"
                        placeholder="Enter GCash reference number"
                        class="field h-11 w-full text-sm font-semibold transition"
                    >
                    @error('reference_no')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Form Actions --}}
                <div class="pt-4 flex flex-col sm:flex-row items-center gap-3">
                    <button
                        type="submit"
                        class="pill w-full sm:flex-1 border border-ink bg-ink px-8 py-3.5 text-xs font-semibold tracking-[0.1em] text-white hover:bg-neutral-800 transition shadow-xs cursor-pointer"
                    >
                        SAVE &amp; PRINT RECEIPT
                    </button>
                    <a
                        href="{{ route('admin.appointments.index') }}"
                        class="pill w-full sm:w-auto text-center border border-line bg-white px-7 py-3.5 text-xs font-semibold text-ink hover:bg-neutral-50 transition"
                    >
                        Cancel
                    </a>
                </div>
            </form>
        </div>

        {{-- RIGHT PANEL: Live Receipt Preview --}}
        <div class="rounded-2xl bg-ivory/70 border border-line p-6 lg:p-8 flex flex-col items-center">
            <p class="self-start text-[11px] font-bold uppercase tracking-[0.14em] text-muted mb-4">
                RECEIPT PREVIEW
            </p>

            <div class="w-full max-w-sm rounded-2xl bg-white p-6 sm:p-7 border border-line/60 shadow-sm text-ink">
                {{-- Receipt Header --}}
                <h3 class="font-display text-3xl uppercase tracking-wider text-center text-ink">
                    BARBERSYNC
                </h3>
                <p class="text-xs text-muted text-center mt-1">Official Receipt</p>

                <hr class="border-t border-line my-4">

                {{-- Receipt Metadata --}}
                <div class="space-y-2 text-xs">
                    <div class="flex justify-between">
                        <span class="text-muted">Receipt no.</span>
                        <span class="font-bold text-ink" x-text="receiptNo"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted">Date</span>
                        <span class="font-semibold text-ink" x-text="currentDateTime"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted">Customer</span>
                        <span class="font-bold text-ink" x-text="customerName"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted">Barber</span>
                        <span class="font-bold text-ink" x-text="barberName"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted">Payment</span>
                        <span class="font-bold text-ink uppercase tracking-wide" x-text="methodLabel"></span>
                    </div>
                    <template x-if="method === 'gcash' && referenceNo">
                        <div class="flex justify-between text-[11px] text-muted">
                            <span>Ref no.</span>
                            <span class="font-mono" x-text="referenceNo"></span>
                        </div>
                    </template>
                </div>

                <hr class="border-t border-line my-4">

                {{-- Receipt Items --}}
                <div class="space-y-2 text-xs">
                    <template x-for="(service, idx) in renderedServices" :key="idx">
                        <div class="flex justify-between">
                            <span class="text-ink font-medium" x-text="service.name"></span>
                            <span class="font-semibold text-ink" x-text="'₱' + formatMoney(service.price)"></span>
                        </div>
                    </template>

                    <div class="flex justify-between text-muted pt-1">
                        <span>Discount</span>
                        <span x-text="discount > 0 ? '-₱' + formatMoney(discount) : '₱0'"></span>
                    </div>
                </div>

                <hr class="border-t border-line my-4">

                {{-- Receipt Total --}}
                <div class="flex items-end justify-between pt-1">
                    <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-muted">TOTAL</span>
                    <span class="font-display text-3xl font-bold tracking-tight text-ink" x-text="'₱' + formatMoney(total)"></span>
                </div>

                {{-- Receipt Footer --}}
                <p class="mt-8 text-xs text-muted text-center">
                    Thank you! See you again.
                </p>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('paymentCheckout', (config) => ({
                    renderedServices: config.services || [],
                    availableActiveServices: config.allActiveServices || [],
                    receiptNo: config.receiptNo || 'BS-RECEIPT-PREVIEW',
                    customerName: config.customerName || 'Customer',
                    barberName: config.barberName || 'Barber',
                    currentDateTime: config.currentDateTime || '',
                    discount: config.oldDiscount || 0,
                    method: config.oldMethod || 'cash',
                    referenceNo: config.oldReferenceNo || '',

                    get extraServices() {
                        return this.renderedServices.filter(s => !s.is_booked);
                    },

                    get subtotal() {
                        return this.renderedServices.reduce((sum, s) => sum + Number(s.price || 0), 0);
                    },

                    get total() {
                        const disc = Number(this.discount) || 0;
                        return Math.max(0, this.subtotal - disc);
                    },

                    get methodLabel() {
                        switch (this.method) {
                            case 'gcash': return 'GCash';
                            case 'card': return 'Card';
                            default: return 'Cash';
                        }
                    },

                    formatMoney(amount) {
                        return Number(amount || 0).toLocaleString('en-PH', {
                            minimumFractionDigits: 0,
                            maximumFractionDigits: 2,
                        });
                    },

                    addExtraService(service) {
                        this.renderedServices.push({
                            id: service.id,
                            name: service.name,
                            duration: service.duration_minutes,
                            price: Number(service.price),
                            is_booked: false,
                        });
                    },

                    removeService(index) {
                        if (!this.renderedServices[index].is_booked) {
                            this.renderedServices.splice(index, 1);
                        }
                    }
                }));
            });
        </script>
    @endpush
</x-layouts.admin>
