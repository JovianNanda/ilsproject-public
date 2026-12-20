<?php

namespace App\Http\Controllers;

use App\Http\Requests\Inventory\StockOverviewFilterRequest;
use App\Http\Requests\Inventory\UpdateMinimumStockRequest;
use App\Models\Color;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Size;
use App\Models\Store;
use App\Services\StockOverviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StockOverviewController extends Controller
{
    public function __construct(
        private readonly StockOverviewService $stockOverviewService
    ) {}

    public function index(StockOverviewFilterRequest $request): View
    {
        Gate::authorize('view-inventory');

        $validated = $request->validated();
        $storeId = isset($validated['store_id']) ? (int) $validated['store_id'] : null;

        return view('stock-overview.index', [
            'stats' => $this->stockOverviewService->getOverviewStats($storeId),
            'inventories' => $this->stockOverviewService->getFilteredStock($validated),
            'stores' => Store::query()->active()->orderBy('id')->get(),
            'categories' => ProductCategory::query()->orderBy('id')->get(),
            'products' => Product::query()->orderBy('name')->get(),
            'colors' => Color::query()->orderBy('name')->get(),
            'sizes' => Size::query()->ordered()->get(),
            'filters' => [
                'store_id' => $storeId,
                'category_id' => isset($validated['category_id']) ? (int) $validated['category_id'] : null,
                'product_id' => isset($validated['product_id']) ? (int) $validated['product_id'] : null,
                'color_id' => isset($validated['color_id']) ? (int) $validated['color_id'] : null,
                'size_id' => isset($validated['size_id']) ? (int) $validated['size_id'] : null,
                'stock_state' => $validated['stock_state'] ?? 'all',
                'search' => $validated['search'] ?? null,
            ],
        ]);
    }

    public function updateMinimumStock(UpdateMinimumStockRequest $request, Inventory $inventory): RedirectResponse
    {
        Gate::authorize('manage-stock-operations');
        abort_unless(
            $request->user()->canOperateStore($inventory->store_id),
            403,
            'You can only update minimum stock for your assigned store.'
        );

        $minimumStock = (int) $request->validated('minimum_stock');
        $this->stockOverviewService->updateMinimumStock($inventory, $minimumStock);

        $sku = $inventory->productVariant?->sku ?? "#{$inventory->id}";
        $storeName = $inventory->store?->name ?? 'Store';

        return back()->with('status', "Minimum stock threshold for [{$sku}] at {$storeName} updated to {$minimumStock}.");
    }
}
