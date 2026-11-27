<x-layouts.admin
    title="REPORTS"
    subtitle="Sales, appointments, barber performance and commissions"
>
    <x-slot name="actions">
        <x-btn
            variant="secondary"
            size="sm"
            :href="route('admin.reports.pdf', ['type' => $type, 'from' => $from, 'to' => $to])"
        >
            Export PDF
        </x-btn>
        <x-btn
            variant="primary"
            size="sm"
            :href="route('admin.reports.excel', ['type' => $type, 'from' => $from, 'to' => $to])"
        >
            Export Excel
        </x-btn>
    </x-slot>

    <div class="space-y-6">
        {{-- Filter Card --}}
        <div class="card rounded-2xl bg-white p-5 sm:p-6 border border-line shadow-sm">
            <form method="GET" action="{{ route('admin.reports.index') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-[1.2fr_1fr_1fr_auto] items-end">
                <div>
                    <label for="report-type" class="block text-[11px] font-semibold uppercase tracking-[0.14em] text-muted mb-1.5">
                        REPORT TYPE
                    </label>
                    <select id="report-type" name="type" class="field h-11 w-full text-xs font-semibold">
                        @foreach ($types as $key => $label)
                            <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="report-from" class="block text-[11px] font-semibold uppercase tracking-[0.14em] text-muted mb-1.5">
                        FROM
                    </label>
                    <input
                        id="report-from"
                        type="date"
                        name="from"
                        value="{{ $from }}"
                        class="field h-11 w-full text-xs font-semibold"
                    >
                </div>

                <div>
                    <label for="report-to" class="block text-[11px] font-semibold uppercase tracking-[0.14em] text-muted mb-1.5">
                        TO
                    </label>
                    <input
                        id="report-to"
                        type="date"
                        name="to"
                        value="{{ $to }}"
                        class="field h-11 w-full text-xs font-semibold"
                    >
                </div>

                <div class="flex items-end">
                    <button
                        type="submit"
                        class="pill w-full lg:w-auto border border-ink bg-ink px-7 py-3 text-xs font-semibold tracking-[0.08em] text-white hover:bg-neutral-800 transition cursor-pointer"
                    >
                        Generate
                    </button>
                </div>
            </form>
            <x-form-errors class="mt-3" />
        </div>

        @if ($type === 'sales')
            {{-- Sales Report Stat Cards --}}
            <div class="grid gap-4 sm:grid-cols-3">
                <x-stat-card
                    label="TOTAL SALES"
                    :value="\App\Support\Money::format($report['totals']['sales'])"
                    :meta="$report['totals']['transactions'] . ' ' . Str::plural('transaction', $report['totals']['transactions'])"
                    dark
                />
                <x-stat-card
                    label="BARBER COMMISSION"
                    :value="\App\Support\Money::format($report['totals']['commission'])"
                    :meta="$report['totals']['commission_percent'] . '% of total sales'"
                />
                <x-stat-card
                    label="NET TO SHOP"
                    :value="\App\Support\Money::format($report['totals']['net'])"
                    meta="After commissions"
                />
            </div>

            {{-- Sales Table + Chart.js Grouped Bar Chart --}}
            <div class="grid gap-6 xl:grid-cols-[1.6fr_1fr] items-start">
                <div class="card overflow-hidden rounded-2xl bg-white border border-line shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="w-full border-separate border-spacing-0 text-left">
                            <thead>
                                <tr class="bg-ivory text-[10px] uppercase tracking-[0.14em] text-ink/80">
                                    <th class="py-3.5 pl-6 pr-4 font-semibold border-b border-line">DATE</th>
                                    <th class="py-3.5 px-4 font-semibold border-b border-line text-right">TRANSACTIONS</th>
                                    <th class="py-3.5 px-4 font-semibold border-b border-line text-right">TOTAL SALES</th>
                                    <th class="py-3.5 px-4 font-semibold border-b border-line text-right">COMMISSION</th>
                                    <th class="py-3.5 pl-4 pr-6 font-semibold border-b border-line text-right">NET</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line text-xs">
                                @forelse ($report['rows'] as $row)
                                    <tr class="transition hover:bg-neutral-50/70">
                                        <td class="py-3.5 pl-6 pr-4 font-bold text-ink whitespace-nowrap">{{ $row['date_label'] }}</td>
                                        <td class="py-3.5 px-4 text-right text-muted">{{ $row['transactions'] }}</td>
                                        <td class="py-3.5 px-4 text-right font-semibold text-ink whitespace-nowrap">{{ \App\Support\Money::format($row['sales']) }}</td>
                                        <td class="py-3.5 px-4 text-right text-muted whitespace-nowrap">{{ \App\Support\Money::format($row['commission']) }}</td>
                                        <td class="py-3.5 pl-4 pr-6 text-right font-semibold text-ink whitespace-nowrap">{{ \App\Support\Money::format($row['net']) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-12 text-center text-muted">
                                            <p class="font-display text-2xl uppercase">NO SALES IN THIS RANGE</p>
                                            <p class="mt-1 text-xs">Try widening the date range above.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="bg-ivory text-xs font-bold text-ink">
                                    <td class="py-3.5 pl-6 pr-4 border-t border-line">Total</td>
                                    <td class="py-3.5 px-4 text-right border-t border-line">{{ $report['totals']['transactions'] }}</td>
                                    <td class="py-3.5 px-4 text-right border-t border-line whitespace-nowrap">{{ \App\Support\Money::format($report['totals']['sales']) }}</td>
                                    <td class="py-3.5 px-4 text-right border-t border-line whitespace-nowrap">{{ \App\Support\Money::format($report['totals']['commission']) }}</td>
                                    <td class="py-3.5 pl-4 pr-6 text-right border-t border-line whitespace-nowrap">{{ \App\Support\Money::format($report['totals']['net']) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                {{-- Chart.js Grouped Bar Chart --}}
                <div class="card rounded-2xl bg-white p-6 border border-line shadow-sm">
                    <h2 class="font-display text-2xl uppercase tracking-wider text-ink">
                        SALES VS COMMISSION
                    </h2>

                    <div class="mt-3 flex items-center gap-4 text-[11px] font-medium text-muted">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-xs bg-ink"></span>
                            Sales
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-xs border border-ink/30 bg-ivory"></span>
                            Commission
                        </span>
                    </div>

                    <div class="mt-4 h-64">
                        <canvas id="salesCommissionChart"></canvas>
                    </div>
                </div>
            </div>
        @elseif ($type === 'appointments')
            {{-- Appointments Report --}}
            <div class="grid gap-4 sm:grid-cols-3">
                <x-stat-card
                    label="TOTAL APPOINTMENTS"
                    :value="$report['totals']['total']"
                    meta="All statuses in date range"
                    dark
                />
                <x-stat-card
                    label="COMPLETED"
                    :value="$report['totals']['completed']"
                    :meta="$report['totals']['confirmed'] . ' confirmed · ' . $report['totals']['pending'] . ' pending'"
                />
                <x-stat-card
                    label="CANCELLED & NO-SHOW"
                    :value="$report['totals']['cancelled'] + $report['totals']['no_show']"
                    :meta="$report['totals']['cancelled'] . ' cancelled · ' . $report['totals']['no_show'] . ' no-show'"
                />
            </div>

            <div class="card overflow-hidden rounded-2xl bg-white border border-line shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px] border-separate border-spacing-0 text-left">
                        <thead>
                            <tr class="bg-ivory text-[10px] uppercase tracking-[0.14em] text-ink/80">
                                <th class="py-3.5 pl-6 pr-4 font-semibold border-b border-line">DATE</th>
                                <th class="py-3.5 px-4 font-semibold border-b border-line text-right">TOTAL</th>
                                <th class="py-3.5 px-4 font-semibold border-b border-line text-right">PENDING</th>
                                <th class="py-3.5 px-4 font-semibold border-b border-line text-right">CONFIRMED</th>
                                <th class="py-3.5 px-4 font-semibold border-b border-line text-right">IN PROGRESS</th>
                                <th class="py-3.5 px-4 font-semibold border-b border-line text-right">COMPLETED</th>
                                <th class="py-3.5 px-4 font-semibold border-b border-line text-right">CANCELLED</th>
                                <th class="py-3.5 pl-4 pr-6 font-semibold border-b border-line text-right">NO-SHOW</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line text-xs">
                            @forelse ($report['rows'] as $row)
                                <tr class="transition hover:bg-neutral-50/70">
                                    <td class="py-3.5 pl-6 pr-4 font-bold text-ink">{{ $row['date_label'] }}</td>
                                    <td class="py-3.5 px-4 text-right font-semibold text-ink">{{ $row['total'] }}</td>
                                    <td class="py-3.5 px-4 text-right text-muted">{{ $row['pending'] }}</td>
                                    <td class="py-3.5 px-4 text-right text-muted">{{ $row['confirmed'] }}</td>
                                    <td class="py-3.5 px-4 text-right text-muted">{{ $row['in_progress'] }}</td>
                                    <td class="py-3.5 px-4 text-right font-semibold text-ink">{{ $row['completed'] }}</td>
                                    <td class="py-3.5 px-4 text-right text-muted">{{ $row['cancelled'] }}</td>
                                    <td class="py-3.5 pl-4 pr-6 text-right text-muted">{{ $row['no_show'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-12 text-center text-muted">
                                        <p class="font-display text-2xl uppercase">NO APPOINTMENTS IN THIS RANGE</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="bg-ivory text-xs font-bold text-ink">
                                <td class="py-3.5 pl-6 pr-4 border-t border-line">Total</td>
                                <td class="py-3.5 px-4 text-right border-t border-line">{{ $report['totals']['total'] }}</td>
                                <td class="py-3.5 px-4 text-right border-t border-line">{{ $report['totals']['pending'] }}</td>
                                <td class="py-3.5 px-4 text-right border-t border-line">{{ $report['totals']['confirmed'] }}</td>
                                <td class="py-3.5 px-4 text-right border-t border-line">{{ $report['totals']['in_progress'] }}</td>
                                <td class="py-3.5 px-4 text-right border-t border-line">{{ $report['totals']['completed'] }}</td>
                                <td class="py-3.5 px-4 text-right border-t border-line">{{ $report['totals']['cancelled'] }}</td>
                                <td class="py-3.5 pl-4 pr-6 text-right border-t border-line">{{ $report['totals']['no_show'] }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @elseif ($type === 'barbers')
            {{-- Barber Performance & Commissions --}}
            <div class="grid gap-4 sm:grid-cols-3">
                <x-stat-card
                    label="TOTAL SALES"
                    :value="\App\Support\Money::format($report['totals']['sales'])"
                    :meta="$report['totals']['completed'] . ' completed services'"
                    dark
                />
                <x-stat-card
                    label="BARBER COMMISSIONS"
                    :value="\App\Support\Money::format($report['totals']['commission'])"
                    meta="Total earned across chairs"
                />
                <x-stat-card
                    label="NET TO SHOP"
                    :value="\App\Support\Money::format($report['totals']['net'])"
                    meta="After commissions"
                />
            </div>

            <div class="card overflow-hidden rounded-2xl bg-white border border-line shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] border-separate border-spacing-0 text-left">
                        <thead>
                            <tr class="bg-ivory text-[10px] uppercase tracking-[0.14em] text-ink/80">
                                <th class="py-3.5 pl-6 pr-4 font-semibold border-b border-line">BARBER</th>
                                <th class="py-3.5 px-4 font-semibold border-b border-line text-right">BOOKINGS</th>
                                <th class="py-3.5 px-4 font-semibold border-b border-line text-right">COMPLETED</th>
                                <th class="py-3.5 px-4 font-semibold border-b border-line text-right">RATE</th>
                                <th class="py-3.5 px-4 font-semibold border-b border-line text-right">TOTAL SALES</th>
                                <th class="py-3.5 px-4 font-semibold border-b border-line text-right">COMMISSION</th>
                                <th class="py-3.5 pl-4 pr-6 font-semibold border-b border-line text-right">NET TO SHOP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line text-xs">
                            @foreach ($report['rows'] as $row)
                                <tr class="transition hover:bg-neutral-50/70">
                                    <td class="py-3.5 pl-6 pr-4">
                                        <p class="font-bold text-ink">{{ $row['name'] }}</p>
                                        <p class="text-[11px] text-muted">{{ $row['specialty'] }}</p>
                                    </td>
                                    <td class="py-3.5 px-4 text-right text-muted">{{ $row['bookings'] }}</td>
                                    <td class="py-3.5 px-4 text-right text-ink font-semibold">{{ $row['completed'] }}</td>
                                    <td class="py-3.5 px-4 text-right text-muted">{{ number_format($row['commission_rate'], 0) }}%</td>
                                    <td class="py-3.5 px-4 text-right font-semibold text-ink">{{ \App\Support\Money::format($row['sales']) }}</td>
                                    <td class="py-3.5 px-4 text-right text-muted">{{ \App\Support\Money::format($row['commission']) }}</td>
                                    <td class="py-3.5 pl-4 pr-6 text-right font-semibold text-ink">{{ \App\Support\Money::format($row['net']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="bg-ivory text-xs font-bold text-ink">
                                <td class="py-3.5 pl-6 pr-4 border-t border-line">Total</td>
                                <td class="py-3.5 px-4 text-right border-t border-line">{{ $report['totals']['bookings'] }}</td>
                                <td class="py-3.5 px-4 text-right border-t border-line">{{ $report['totals']['completed'] }}</td>
                                <td class="py-3.5 px-4 text-right border-t border-line">—</td>
                                <td class="py-3.5 px-4 text-right border-t border-line">{{ \App\Support\Money::format($report['totals']['sales']) }}</td>
                                <td class="py-3.5 px-4 text-right border-t border-line">{{ \App\Support\Money::format($report['totals']['commission']) }}</td>
                                <td class="py-3.5 pl-4 pr-6 text-right border-t border-line">{{ \App\Support\Money::format($report['totals']['net']) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @else
            {{-- Customer List --}}
            <div class="grid gap-4 sm:grid-cols-3">
                <x-stat-card
                    label="CUSTOMERS"
                    :value="$report['totals']['customers']"
                    meta="Registered customer accounts"
                />
                <x-stat-card
                    label="VISITS IN RANGE"
                    :value="$report['totals']['visits']"
                    :meta="$report['totals']['completed'] . ' completed'"
                />
                <x-stat-card
                    label="TOTAL SPEND"
                    :value="\App\Support\Money::format($report['totals']['spent'])"
                    meta="Recorded in selected range"
                    dark
                />
            </div>

            <div class="card overflow-hidden rounded-2xl bg-white border border-line shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] border-separate border-spacing-0 text-left">
                        <thead>
                            <tr class="bg-ivory text-[10px] uppercase tracking-[0.14em] text-ink/80">
                                <th class="py-3.5 pl-6 pr-4 font-semibold border-b border-line">CUSTOMER</th>
                                <th class="py-3.5 px-4 font-semibold border-b border-line">MOBILE</th>
                                <th class="py-3.5 px-4 font-semibold border-b border-line">EMAIL</th>
                                <th class="py-3.5 px-4 font-semibold border-b border-line text-right">VISITS</th>
                                <th class="py-3.5 px-4 font-semibold border-b border-line text-right">COMPLETED</th>
                                <th class="py-3.5 px-4 font-semibold border-b border-line text-right">TOTAL SPENT</th>
                                <th class="py-3.5 pl-4 pr-6 font-semibold border-b border-line text-right">LAST VISIT</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line text-xs">
                            @forelse ($report['rows'] as $row)
                                <tr class="transition hover:bg-neutral-50/70">
                                    <td class="py-3.5 pl-6 pr-4 font-bold text-ink">{{ $row['name'] }}</td>
                                    <td class="py-3.5 px-4 text-muted font-mono">{{ $row['phone'] }}</td>
                                    <td class="py-3.5 px-4 text-muted">{{ $row['email'] }}</td>
                                    <td class="py-3.5 px-4 text-right text-muted">{{ $row['visits'] }}</td>
                                    <td class="py-3.5 px-4 text-right text-ink font-semibold">{{ $row['completed'] }}</td>
                                    <td class="py-3.5 px-4 text-right font-semibold text-ink">{{ \App\Support\Money::format($row['spent']) }}</td>
                                    <td class="py-3.5 pl-4 pr-6 text-right text-muted">{{ $row['last_visit'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12 text-center text-muted">
                                        <p class="font-display text-2xl uppercase">NO CUSTOMERS FOUND</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="bg-ivory text-xs font-bold text-ink">
                                <td class="py-3.5 pl-6 pr-4 border-t border-line">Total ({{ $report['totals']['customers'] }})</td>
                                <td class="py-3.5 px-4 border-t border-line"></td>
                                <td class="py-3.5 px-4 border-t border-line"></td>
                                <td class="py-3.5 px-4 text-right border-t border-line">{{ $report['totals']['visits'] }}</td>
                                <td class="py-3.5 px-4 text-right border-t border-line">{{ $report['totals']['completed'] }}</td>
                                <td class="py-3.5 px-4 text-right border-t border-line">{{ \App\Support\Money::format($report['totals']['spent']) }}</td>
                                <td class="py-3.5 pl-4 pr-6 border-t border-line"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @endif
    </div>

    @if ($type === 'sales')
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    const canvas = document.getElementById('salesCommissionChart');
                    if (!canvas || !window.Chart) return;

                    const chartData = @js($report['chart']);

                    new window.Chart(canvas.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: chartData.labels,
                            datasets: [
                                {
                                    label: 'Sales',
                                    data: chartData.sales,
                                    backgroundColor: '#000000',
                                    borderRadius: 6,
                                    borderSkipped: false,
                                },
                                {
                                    label: 'Commission',
                                    data: chartData.commission,
                                    backgroundColor: '#E6E2D1',
                                    borderColor: '#000000',
                                    borderWidth: 1,
                                    borderRadius: 6,
                                    borderSkipped: false,
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    callbacks: {
                                        label: (ctx) => `${ctx.dataset.label}: ₱${Number(ctx.raw).toLocaleString('en-PH')}`,
                                    }
                                }
                            },
                            scales: {
                                x: {
                                    grid: { display: false },
                                    border: { display: false },
                                    ticks: { font: { family: 'Montserrat', size: 11 }, color: '#7A7A7A' }
                                },
                                y: {
                                    beginAtZero: true,
                                    grid: { color: '#EDEDED' },
                                    border: { display: false },
                                    ticks: {
                                        font: { family: 'Montserrat', size: 10 },
                                        color: '#7A7A7A',
                                        callback: (val) => '₱' + Number(val).toLocaleString('en-PH')
                                    }
                                }
                            }
                        }
                    });
                });
            </script>
        @endpush
    @endif
</x-layouts.admin>
