<x-layouts.admin
    title="AUDIT LOGS"
    subtitle="A tamper-evident ledger of appointments, payments, inventory adjustments, and status changes across the shop."
>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <x-stat-card label="Total Log Entries" :value="number_format($totalLogs)" meta="Recorded management events" />
        <x-stat-card label="Recorded Today" :value="number_format($todayLogs)" meta="Actions captured since midnight" />
        <x-stat-card label="System Integrity" value="ACTIVE" dark meta="Immutable JSON log entries" />
    </div>

    <section class="card mt-4 p-5 lg:p-6" x-data="{ inspectModalOpen: false, currentLog: null }">
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="flex flex-col gap-3 border-b border-line pb-5 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="audit-search" class="label mb-2 block">Search Action</label>
                <input id="audit-search" name="q" type="search" value="{{ $search }}" placeholder="e.g. inventory, appointment, payment..." class="field">
            </div>

            <div class="sm:w-56">
                <label for="audit-action" class="label mb-2 block">Event Type</label>
                <select id="audit-action" name="action" class="field">
                    <option value="">All events</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected($selectedAction === $action)>{{ $action }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:w-48">
                <label for="audit-user" class="label mb-2 block">Staff / Actor</label>
                <select id="audit-user" name="user_id" class="field">
                    <option value="">All actors</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected((string)$selectedUser === (string)$u->id)>{{ $u->name }} ({{ $u->role?->label() }})</option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-2">
                <x-btn type="submit" size="sm">Filter</x-btn>
                @if ($search !== '' || $selectedAction !== '' || ! empty($selectedUser))
                    <x-btn :href="route('admin.audit-logs.index')" variant="ghost" size="sm">Clear</x-btn>
                @endif
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="mt-2 w-full min-w-[760px] border-separate border-spacing-0 text-left">
                <thead>
                    <tr class="text-[10px] uppercase tracking-[0.16em] text-muted">
                        <th class="py-4 pr-4 font-semibold">Timestamp</th>
                        <th class="px-4 py-4 font-semibold">Action</th>
                        <th class="px-4 py-4 font-semibold">Actor</th>
                        <th class="px-4 py-4 font-semibold">Details Summary</th>
                        <th class="py-4 pl-4 text-right font-semibold">Payload</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr class="border-t border-line align-middle text-sm">
                            <td class="whitespace-nowrap py-4 pr-4 text-xs font-medium text-ink">
                                <p>{{ $log->created_at?->format('M d, Y') }}</p>
                                <p class="text-[11px] text-muted">{{ $log->created_at?->format('h:i:s A') }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4">
                                <span class="inline-flex items-center rounded-md border border-line bg-paper px-2.5 py-1 font-mono text-[11px] font-semibold text-ink">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4">
                                @if ($log->user)
                                    <div class="flex items-center gap-2">
                                        <x-avatar :name="$log->user->name" size="sm" />
                                        <div>
                                            <p class="text-xs font-semibold text-ink">{{ $log->user->name }}</p>
                                            <p class="text-[10px] uppercase tracking-wider text-muted">{{ $log->user->role?->label() }}</p>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-xs text-muted">System / Public</span>
                                @endif
                            </td>
                            <td class="max-w-[320px] truncate px-4 py-4 text-xs text-muted">
                                @if (is_array($log->details))
                                    @php
                                        $summary = collect($log->details)
                                            ->map(fn ($val, $key) => is_scalar($val) ? "{$key}: {$val}" : null)
                                            ->filter()
                                            ->take(3)
                                            ->join(' | ');
                                    @endphp
                                    <span>{{ $summary ?: json_encode($log->details) }}</span>
                                @else
                                    <span>—</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap py-4 pl-4 text-right">
                                <button
                                    type="button"
                                    @click="currentLog = {{ json_encode(['id' => $log->id, 'action' => $log->action, 'created_at' => $log->created_at?->format('Y-m-d H:i:s'), 'user' => $log->user?->name, 'details' => $log->details]) }}; inspectModalOpen = true;"
                                    class="inline-flex h-8 items-center rounded-full border border-ink/20 px-3 text-[11px] font-semibold text-ink transition hover:border-ink hover:bg-ivory"
                                >
                                    View JSON
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-sm text-muted">
                                No audit log events recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="mt-6 border-t border-line pt-4">
                {{ $logs->links() }}
            </div>
        @endif

        {{-- Log Inspector Modal --}}
        <div
            x-cloak
            x-show="inspectModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
        >
            <div
                x-show="inspectModalOpen"
                x-transition.opacity
                class="fixed inset-0 bg-ink/60 backdrop-blur-xs"
                @click="inspectModalOpen = false"
            ></div>

            <div
                x-show="inspectModalOpen"
                x-transition
                class="relative w-full max-w-xl rounded-2xl border border-line bg-white p-6 shadow-xl"
            >
                <div class="flex items-center justify-between border-b border-line pb-4">
                    <div>
                        <h3 class="font-display text-lg font-bold tracking-tight text-ink uppercase">Log Detail</h3>
                        <p class="text-xs text-muted" x-text="currentLog ? currentLog.action + ' • ' + currentLog.created_at : ''"></p>
                    </div>
                    <button
                        type="button"
                        @click="inspectModalOpen = false"
                        class="text-muted hover:text-ink"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="mt-4 space-y-3">
                    <div>
                        <span class="text-[10px] uppercase font-bold tracking-wider text-muted">Actor:</span>
                        <p class="text-xs font-semibold text-ink" x-text="currentLog ? (currentLog.user || 'System / Unauthenticated') : ''"></p>
                    </div>

                    <div>
                        <span class="text-[10px] uppercase font-bold tracking-wider text-muted">Payload Details:</span>
                        <pre class="mt-1 max-h-72 overflow-y-auto rounded-xl border border-line bg-paper p-4 font-mono text-xs text-ink whitespace-pre-wrap" x-text="currentLog ? JSON.stringify(currentLog.details, null, 2) : ''"></pre>
                    </div>
                </div>

                <div class="mt-6 flex justify-end border-t border-line pt-4">
                    <x-btn type="button" size="sm" @click="inspectModalOpen = false">Close</x-btn>
                </div>
            </div>
        </div>
    </section>
</x-layouts.admin>
