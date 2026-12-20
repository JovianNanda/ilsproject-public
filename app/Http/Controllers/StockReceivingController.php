<?php

namespace App\Http\Controllers;

use App\Http\Requests\Inventory\StockReceivingFilterRequest;
use App\Http\Requests\Inventory\StoreStockReceivingRequest;
use App\Models\StockReceiving;
use App\Models\Store;
use App\Services\StockReceivingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StockReceivingController extends Controller
{
    public function __construct(
        private readonly StockReceivingService $receivingService
    ) {}

    public function index(StockReceivingFilterRequest $request): View
    {
        Gate::authorize('manage-stock-operations');

        $validated = $request->validated();
        $storeId = isset($validated['store_id']) ? (int) $validated['store_id'] : null;

        return view('stock-receiving.index', [
            'stats' => $this->receivingService->getSummaryStats($storeId),
            'receivings' => $this->receivingService->listReceivings($validated),
            'stores' => Store::query()->active()->orderBy('id')->get(),
            'filters' => [
                'store_id' => $storeId,
                'date_from' => $validated['date_from'] ?? null,
                'date_to' => $validated['date_to'] ?? null,
                'search' => $validated['search'] ?? null,
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('manage-stock-operations');

        $options = $this->receivingService->getFormOptions();

        return view('stock-receiving.create', [
            'stores' => $options['stores'],
            'variants' => $options['variants'],
        ]);
    }

    public function store(StoreStockReceivingRequest $request): RedirectResponse
    {
        Gate::authorize('manage-stock-operations');

        $validated = $request->validated();
        abort_unless(
            $request->user()->canOperateStore((int) $validated['store_id']),
            403,
            'You can only record stock receiving for your assigned store.'
        );

        try {
            $receiving = $this->receivingService->recordReceiving($validated, $request->user());
        } catch (\DomainException $e) {
            return back()->withInput()->withErrors(['receiving' => $e->getMessage()]);
        }

        return redirect()
            ->route('stock-receiving.show', $receiving)
            ->with('status', "Stock receiving batch [{$receiving->reference_number}] recorded and store inventory updated.");
    }

    public function show(StockReceiving $stockReceiving): View
    {
        Gate::authorize('manage-stock-operations');

        $stockReceiving->load([
            'store',
            'receiver',
            'items.productVariant.product.category',
            'items.productVariant.color',
            'items.productVariant.size',
            'movements' => fn ($query) => $query
                ->with(['store', 'productVariant.product', 'productVariant.color', 'productVariant.size', 'user'])
                ->orderBy('occurred_at')
                ->orderBy('id'),
        ]);

        return view('stock-receiving.show', [
            'receiving' => $stockReceiving,
        ]);
    }
}
