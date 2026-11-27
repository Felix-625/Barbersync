<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustStockRequest;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Product;
use App\Services\AuditLogger;
use App\Support\CaseInsensitive;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        protected AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Product::class);

        $search = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('stock_status', '');

        $products = Product::query()
            ->when($search !== '', function ($query) use ($search): void {
                $operator = CaseInsensitive::operator();
                $like = CaseInsensitive::contains($search);
                $query->where('name', $operator, $like);
            })
            ->when($filter === 'low_stock', function ($query): void {
                $query->whereColumn('stock_qty', '<=', 'reorder_level');
            })
            ->when($filter === 'in_stock', function ($query): void {
                $query->whereColumn('stock_qty', '>', 'reorder_level');
            })
            ->when($filter === 'out_of_stock', function ($query): void {
                $query->where('stock_qty', '<=', 0);
            })
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $totalProducts = Product::query()->count();
        $lowStockCount = Product::query()->whereColumn('stock_qty', '<=', 'reorder_level')->count();
        $outOfStockCount = Product::query()->where('stock_qty', '<=', 0)->count();
        $totalValuation = (float) (Product::query()->sum(DB::raw('stock_qty * price')) ?? 0);

        return view('admin.products.index', [
            'products' => $products,
            'search' => $search,
            'stockStatus' => $filter,
            'totalProducts' => $totalProducts,
            'lowStockCount' => $lowStockCount,
            'outOfStockCount' => $outOfStockCount,
            'totalValuation' => $totalValuation,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);

        return view('admin.products.form', [
            'product' => new Product([
                'stock_qty' => 0,
                'reorder_level' => 5,
            ]),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $this->authorize('create', Product::class);

        $product = Product::query()->create($request->validated());

        $this->auditLogger->log('inventory.product_created', [
            'product_id' => $product->id,
            'name' => $product->name,
            'price' => (float) $product->price,
            'stock_qty' => $product->stock_qty,
            'reorder_level' => $product->reorder_level,
        ]);

        return redirect()
            ->route('admin.products.index')
            ->with('success', "Product '{$product->name}' added to inventory.");
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);

        return view('admin.products.form', [
            'product' => $product,
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->authorize('update', $product);

        $oldAttributes = $product->only(['name', 'price', 'stock_qty', 'reorder_level']);
        $product->update($request->validated());

        $this->auditLogger->log('inventory.product_updated', [
            'product_id' => $product->id,
            'name' => $product->name,
            'old' => $oldAttributes,
            'new' => $product->only(['name', 'price', 'stock_qty', 'reorder_level']),
        ]);

        return redirect()
            ->route('admin.products.index')
            ->with('success', "Product '{$product->name}' updated.");
    }

    public function adjustStock(AdjustStockRequest $request, Product $product): RedirectResponse
    {
        $this->authorize('adjustStock', $product);

        $validated = $request->validated();
        $type = $validated['type'];
        $amount = (int) $validated['amount'];
        $reason = $validated['reason'];

        $oldQty = $product->stock_qty;
        $newQty = match ($type) {
            'add' => $oldQty + $amount,
            'subtract' => $oldQty - $amount,
            'set' => $amount,
        };

        if ($newQty < 0) {
            throw ValidationException::withMessages([
                'amount' => "Cannot reduce stock below 0. Current stock is {$oldQty}.",
            ]);
        }

        $product->update(['stock_qty' => $newQty]);

        $this->auditLogger->log('inventory.stock_adjusted', [
            'product_id' => $product->id,
            'name' => $product->name,
            'adjustment_type' => $type,
            'amount' => $amount,
            'old_qty' => $oldQty,
            'new_qty' => $newQty,
            'reason' => $reason,
        ]);

        return redirect()
            ->route('admin.products.index')
            ->with('success', "Stock for '{$product->name}' updated from {$oldQty} to {$newQty}.");
    }
}
