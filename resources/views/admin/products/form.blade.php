<x-layouts.admin
    :title="$product->exists ? 'EDIT PRODUCT' : 'NEW PRODUCT'"
    :subtitle="$product->exists ? 'Update product pricing and reorder thresholds.' : 'Add a retail or supply product to track in inventory.'"
>
    <x-slot name="actions">
        <x-btn :href="route('admin.products.index')" variant="secondary" size="sm">Back to inventory</x-btn>
    </x-slot>

    <form
        method="POST"
        action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
        class="grid gap-4 xl:grid-cols-[1.35fr_1fr]"
    >
        @csrf
        @if ($product->exists)
            @method('PUT')
        @endif

        <section class="card p-6 lg:p-8">
            <p class="label">Product Details</p>
            <h2 class="mt-2 text-3xl">RETAIL & SHOP SUPPLY</h2>

            <x-form-errors class="mt-5" />

            <div class="mt-6 space-y-5">
                <div>
                    <x-input-label for="name" value="Product name" />
                    <input id="name" name="name" type="text" value="{{ old('name', $product->name) }}" required maxlength="120" class="field" autofocus placeholder="e.g. Matte Clay Pomade 100g">
                    <x-input-error :messages="$errors->get('name')" />
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <x-input-label for="price" value="Retail Price (₱)" />
                        <input id="price" name="price" type="number" min="0" max="99999.99" step="0.01" value="{{ old('price', $product->price) }}" required class="field" placeholder="0.00">
                        <x-input-error :messages="$errors->get('price')" />
                    </div>

                    <div>
                        <x-input-label for="stock_qty" value="Current Stock (Units)" />
                        <input id="stock_qty" name="stock_qty" type="number" min="0" max="100000" step="1" value="{{ old('stock_qty', $product->stock_qty) }}" required class="field">
                        <x-input-error :messages="$errors->get('stock_qty')" />
                    </div>

                    <div>
                        <x-input-label for="reorder_level" value="Reorder Alert Level" />
                        <input id="reorder_level" name="reorder_level" type="number" min="0" max="10000" step="1" value="{{ old('reorder_level', $product->reorder_level) }}" required class="field">
                        <x-input-error :messages="$errors->get('reorder_level')" />
                    </div>
                </div>

                <p class="text-xs text-muted">
                    When stock falls to or below the Reorder Alert Level, the inventory dashboard flags the item as low stock so staff can reorder.
                </p>
            </div>
        </section>

        <aside class="space-y-4">
            <section class="rounded-2xl bg-ink p-6 text-white lg:p-8">
                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-white/45">Preview</p>
                <div class="mt-6 rounded-2xl bg-white p-5 text-ink">
                    <p class="font-display text-4xl leading-[0.92]">{{ old('name', $product->name) ?: 'PRODUCT NAME' }}</p>
                    <p class="mt-3 text-xs leading-5 text-muted">Retail price and shelf stock</p>
                    <div class="mt-5 flex items-end justify-between gap-3 border-t border-line pt-4">
                        <p class="font-display text-3xl">{{ \App\Support\Money::format(old('price', $product->price) ?: 0) }}</p>
                        <span class="rounded-full border border-line px-3 py-1 text-[10px] uppercase tracking-[0.1em] text-muted">
                            {{ old('stock_qty', $product->stock_qty) ?: 0 }} in stock
                        </span>
                    </div>
                </div>
                <p class="mt-4 text-[11px] leading-5 text-white/50">Changes to products are recorded in the system audit logs.</p>
            </section>

            <section class="card p-6">
                <x-btn type="submit" class="w-full">
                    {{ $product->exists ? 'Save Changes' : 'Create Product' }}
                </x-btn>
                <x-btn :href="route('admin.products.index')" variant="ghost" class="mt-2 w-full">Cancel</x-btn>
            </section>
        </aside>
    </form>
</x-layouts.admin>
