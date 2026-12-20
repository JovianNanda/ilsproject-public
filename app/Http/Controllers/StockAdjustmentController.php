<?php

namespace App\Http\Controllers;

use App\Http\Requests\Inventory\StockAdjustmentFilterRequest;
use App\Http\Requests\Inventory\StoreStockAdjustmentRequest;
use App\Models\StockAdjustment;
use App\Models\Store;
use App\Services\StockAdjustmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StockAdjustmentController extends Controller
{
    public function __construct(
        private readonly StockAdjustmentService $adjustmentService
    ) {}

    public function index(StockAdjustmentFilterRequest $request): View
    {
        Gate::authorize('manage-stock-operations');

        $validated = $request->validated();
        $storeId = isset($validated['store_id']) ? (int) $validated['store_id'] : null;

        return view('stock-adjustment.index', [
            'stats' => $this->adjustmentService->getSummaryStats($storeId),
            'adjustments' => $this->adjustmentService->listAdjustments($validated),
            'stores' => Store::query()->active()->orderBy('id')->get(),
            'filters' => [
                'store_id' => $storeId,
                'direction' => $validated['direction'] ?? 'all',
                'date_from' => $validated['date_from'] ?? null,
                'date_to' => $validated['date_to'] ?? null,
                'search' => $validated['search'] ?? null,
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('manage-stock-operations');

        $options = $this->adjustmentService->getFormOptions();

        return view('stock-adjustment.create', [
            'stores' => $options['stores'],
            'variants' => $options['variants'],
            'stockMap' => $options['stock_map'],
        ]);
    }

    public function store(StoreStockAdjustmentRequest $request): RedirectResponse
    {
        Gate::authorize('manage-stock-operations');

        $validated = $request->validated();
        abort_unless(
            $request->user()->canOperateStore((int) $validated['store_id']),
            403,
            'You can only record stock adjustments for your assigned store.'
        );

        try {
            $adjustment = $this->adjustmentService->recordAdjustment($validated, $request->user());
        } catch (\DomainException $e) {
            return back()->withInput()->withErrors(['adjustment' => $e->getMessage()]);
        }

        return redirect()
            ->route('stock-adjustment.show', $adjustment)
            ->with('status', "Stock adjustment [{$adjustment->reference_number}] applied and logged.");
    }

    public function show(StockAdjustment $stockAdjustment): View
    {
        Gate::authorize('manage-stock-operations');

        $stockAdjustment->load([
            'store',
            'adjuster',
            'productVariant.product.category',
            'productVariant.color',
            'productVariant.size',
            'movements' => fn ($query) => $query
                ->with(['store', 'productVariant.product', 'productVariant.color', 'productVariant.size', 'user'])
                ->orderBy('occurred_at')
                ->orderBy('id'),
        ]);

        return view('stock-adjustment.show', [
            'adjustment' => $stockAdjustment,
        ]);
    }
}
