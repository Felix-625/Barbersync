<x-layouts.admin
    title="INVENTORY"
    subtitle="Track retail hair care, pomades, beard oils, and shop supplies. Adjust stock with audit logs and identify items below reorder thresholds."
>
    <x-slot name="actions">
        <x-btn :href="route('admin.products.create')" size="sm">New product</x-btn>
    </x-slot>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card label="Total Products" :value="number_format($totalProducts)" meta="Products in catalogue" />
        <x-stat-card label="Low Stock Items" :value="number_format($lowStockCount)" meta="At or below reorder level" />
        <x-stat-card label="Out of Stock" :value="number_format($outOfStockCount)" meta="Zero remaining units" />
        <x-stat-card label="Inventory Value" :value="\App\Support\Money::format($totalValuation)" dark meta="Total retail stock value" />
    </div>

    <section class="card mt-4 p-5 lg:p-6" x-data="{ adjustModalOpen: false, selectedProduct: null, adjustType: 'add', adjustAmount: 1, adjustReason: '' }">
        <form method="GET" action="{{ route('admin.products.index') }}" class="flex flex-col gap-3 border-b border-line pb-5 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="product-search" class="label mb-2 block">Search</label>
                <input id="product-search" name="q" type="search" value="{{ $search }}" placeholder="Search by product name..." class="field">
            </div>

            <div class="sm:w-48">
                <label for="stock-status" class="label mb-2 block">Stock Level</label>
                <select id="stock-status" name="stock_status" class="field">
                    <option value="">All items</option>
                    <option value="low_stock" @selected($stockStatus === 'low_stock')>Low stock (Alert)</option>
                    <option value="in_stock" @selected($stockStatus === 'in_stock')>Sufficient stock</option>
                    <option value="out_of_stock" @selected($stockStatus === 'out_of_stock')>Out of stock</option>
                </select>
            </div>

            <div class="flex gap-2">
                <x-btn type="submit" size="sm">Filter</x-btn>
                @if ($search !== '' || $stockStatus !== '')
                    <x-btn :href="route('admin.products.index')" variant="ghost" size="sm">Clear</x-btn>
                @endif
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="mt-2 w-full min-w-[760px] border-separate border-spacing-0 text-left">
                <thead>
                    <tr class="text-[10px] uppercase tracking-[0.16em] text-muted">
                        <th class="py-4 pr-4 font-semibold">Product</th>
                        <th class="px-4 py-4 font-semibold">Price</th>
                        <th class="px-4 py-4 font-semibold">In Stock</th>
                        <th class="px-4 py-4 font-semibold">Reorder Level</th>
                        <th class="px-4 py-4 font-semibold">Status</th>
                        <th class="py-4 pl-4 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        @php
                            $isLow = $product->isLowStock();
                            $isOut = $product->stock_qty <= 0;
                        @endphp
                        <tr class="border-t border-line align-middle text-sm">
                            <td class="py-4 pr-4">
                                <p class="font-semibold text-ink">{{ $product->name }}</p>
                                <p class="mt-0.5 text-[11px] text-muted">SKU #PRD-{{ str_pad((string) $product->id, 4, '0', STR_PAD_LEFT) }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 font-semibold">{{ \App\Support\Money::format($product->price) }}</td>
                            <td class="whitespace-nowrap px-4 py-4">
                                <span @class([
                                    'inline-flex items-center gap-1.5 font-bold',
                                    'text-red-600' => $isOut,
                                    'text-amber-700' => $isLow && ! $isOut,
                                    'text-ink' => ! $isLow && ! $isOut,
                                ])>
                                    {{ number_format($product->stock_qty) }} units
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-xs text-muted">
                                {{ number_format($product->reorder_level) }} units
                            </td>
                            <td class="whitespace-nowrap px-4 py-4">
                                @if ($isOut)
                                    <span class="inline-flex items-center rounded-full border border-red-300 bg-red-50 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-red-700">
                                        Out of stock
                                    </span>
                                @elseif ($isLow)
                                    <span class="inline-flex items-center rounded-full border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-amber-800">
                                        Low stock
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full border border-line bg-paper px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-muted">
                                        In stock
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 pl-4">
                                <div class="flex items-center justify-end gap-2">
                                    <button
                                        type="button"
                                        @click="selectedProduct = {{ json_encode(['id' => $product->id, 'name' => $product->name, 'stock_qty' => $product->stock_qty]) }}; adjustModalOpen = true; adjustType = 'add'; adjustAmount = 1; adjustReason = '';"
                                        class="inline-flex h-8 items-center rounded-full border border-ink/20 px-3 text-[11px] font-semibold text-ink transition hover:border-ink hover:bg-ivory"
                                    >
                                        Adjust Stock
                                    </button>
                                    <x-btn :href="route('admin.products.edit', $product)" variant="secondary" size="sm">Edit</x-btn>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-sm text-muted">
                                No products found. <a href="{{ route('admin.products.create') }}" class="font-semibold text-ink underline">Add your first product</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($products->hasPages())
            <div class="mt-6 border-t border-line pt-4">
                {{ $products->links() }}
            </div>
        @endif

        {{-- Stock Adjustment Modal --}}
        <div
            x-cloak
            x-show="adjustModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
        >
            <div
                x-show="adjustModalOpen"
                x-transition.opacity
                class="fixed inset-0 bg-ink/60 backdrop-blur-xs"
                @click="adjustModalOpen = false"
            ></div>

            <div
                x-show="adjustModalOpen"
                x-transition
                class="relative w-full max-w-md rounded-2xl border border-line bg-white p-6 shadow-xl"
            >
                <div class="flex items-center justify-between border-b border-line pb-4">
                    <div>
                        <h3 class="font-display text-lg font-bold tracking-tight text-ink uppercase">Adjust Stock</h3>
                        <p class="text-xs text-muted" x-text="selectedProduct ? selectedProduct.name + ' (Current: ' + selectedProduct.stock_qty + ' units)' : ''"></p>
                    </div>
                    <button
                        type="button"
                        @click="adjustModalOpen = false"
                        class="text-muted hover:text-ink"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form
                    method="POST"
                    :action="'/admin/inventory/' + (selectedProduct ? selectedProduct.id : '') + '/adjust'"
                    class="mt-4 space-y-4"
                >
                    @csrf
                    <div>
                        <label class="label mb-2 block">Action</label>
                        <div class="grid grid-cols-3 gap-2">
                            <label class="flex cursor-pointer items-center justify-center rounded-xl border border-line p-2 text-xs font-semibold" :class="adjustType === 'add' ? 'bg-ink text-white border-ink' : 'bg-paper text-muted'">
                                <input type="radio" name="type" value="add" x-model="adjustType" class="sr-only">
                                + Add Stock
                            </label>
                            <label class="flex cursor-pointer items-center justify-center rounded-xl border border-line p-2 text-xs font-semibold" :class="adjustType === 'subtract' ? 'bg-ink text-white border-ink' : 'bg-paper text-muted'">
                                <input type="radio" name="type" value="subtract" x-model="adjustType" class="sr-only">
                                - Deduct
                            </label>
                            <label class="flex cursor-pointer items-center justify-center rounded-xl border border-line p-2 text-xs font-semibold" :class="adjustType === 'set' ? 'bg-ink text-white border-ink' : 'bg-paper text-muted'">
                                <input type="radio" name="type" value="set" x-model="adjustType" class="sr-only">
                                Set Total
                            </label>
                        </div>
                    </div>

                    <div>
                        <label for="modal-adjust-amount" class="label mb-2 block">Quantity / Count</label>
                        <input
                            id="modal-adjust-amount"
                            name="amount"
                            type="number"
                            min="0"
                            x-model="adjustAmount"
                            required
                            class="field"
                        >
                    </div>

                    <div>
                        <label for="modal-adjust-reason" class="label mb-2 block">Reason for adjustment</label>
                        <input
                            id="modal-adjust-reason"
                            name="reason"
                            type="text"
                            placeholder="e.g. Weekly restock shipment, Damaged bottle, Stock count correction"
                            x-model="adjustReason"
                            required
                            class="field"
                        >
                    </div>

                    <div class="mt-6 flex justify-end gap-2 border-t border-line pt-4">
                        <x-btn type="button" variant="ghost" size="sm" @click="adjustModalOpen = false">Cancel</x-btn>
                        <x-btn type="submit" size="sm">Save Adjustment</x-btn>
                    </div>
                </form>
            </div>
        </div>
    </section>
</x-layouts.admin>
