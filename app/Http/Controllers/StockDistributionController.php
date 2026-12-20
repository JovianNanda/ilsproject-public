<?php

namespace App\Http\Controllers;

use App\Enums\StockDistributionStatus;
use App\Http\Requests\Inventory\ConfirmStockDistributionRequest;
use App\Http\Requests\Inventory\StockDistributionFilterRequest;
use App\Http\Requests\Inventory\StoreStockDistributionRequest;
use App\Models\StockDistribution;
use App\Models\StockReceiving;
use App\Models\Store;
use App\Services\StockDistributionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StockDistributionController extends Controller
{
    public function __construct(
        private readonly StockDistributionService $distributionService
    ) {}

    public function index(StockDistributionFilterRequest $request): View
    {
        Gate::authorize('manage-stock-operations');

        $validated = $request->validated();

        return view('stock-distribution.index', [
            'stats' => $this->distributionService->getSummaryStats(),
            'distributions' => $this->distributionService->listDistributions($validated),
            'stores' => Store::query()->active()->orderBy('id')->get(),
            'statuses' => StockDistributionStatus::cases(),
            'filters' => [
                'source_store_id' => isset($validated['source_store_id']) ? (int) $validated['source_store_id'] : null,
                'destination_store_id' => isset($validated['destination_store_id']) ? (int) $validated['destination_store_id'] : null,
                'status' => $validated['status'] ?? null,
                'search' => $validated['search'] ?? null,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('manage-stock-operations');

        $options = $this->distributionService->getFormOptions();
        $prefill = null;

        if ($request->filled('from_receiving')) {
            $receiving = StockReceiving::query()
                ->with('items')
                ->find($request->integer('from_receiving'));

            if ($receiving !== null && $request->user()->canOperateStore($receiving->store_id)) {
                $storeStock = $options['stock_map'][(string) $receiving->store_id] ?? [];
                $items = [];

                foreach ($receiving->items as $item) {
                    $available = (int) ($storeStock[(string) $item->product_variant_id] ?? 0);
                    if ($available <= 0) {
                        continue;
                    }

                    $items[] = [
                        'product_variant_id' => $item->product_variant_id,
                        'quantity_sent' => min((int) $item->quantity, $available),
                        'notes' => $item->notes ?? '',
                    ];
                }

                $destinationStore = $options['stores']
                    ->first(fn (Store $store): bool => $store->id !== $receiving->store_id);

                $prefill = [
                    'source_store_id' => $receiving->store_id,
                    'destination_store_id' => $destinationStore?->id,
                    'notes' => __('ui.messages.distribution_from_receiving_note', ['reference' => $receiving->reference_number]),
                    'reference_number' => $receiving->reference_number,
                    'items' => $items,
                ];
            }
        }

        return view('stock-distribution.create', [
            'stores' => $options['stores'],
            'variants' => $options['variants'],
            'stockMap' => $options['stock_map'],
            'prefill' => $prefill,
        ]);
    }

    public function store(StoreStockDistributionRequest $request): RedirectResponse
    {
        Gate::authorize('manage-stock-operations');

        $validated = $request->validated();
        abort_unless(
            $request->user()->canOperateStore((int) $validated['source_store_id']),
            403,
            'You can only dispatch stock from your assigned store.'
        );

        try {
            $distribution = $this->distributionService->createDistribution($validated, $request->user());
        } catch (\DomainException $e) {
            return back()->withInput()->withErrors(['distribution' => $e->getMessage()]);
        }

        return redirect()
            ->route('stock-distribution.show', $distribution)
            ->with('status', "Stock distribution [{$distribution->reference_number}] dispatched and marked In Transit.");
    }

    public function show(StockDistribution $stockDistribution): View
    {
        Gate::authorize('manage-stock-operations');

        $stockDistribution->load([
            'sourceStore',
            'destinationStore',
            'creator',
            'confirmer',
            'items.productVariant.product.category',
            'items.productVariant.color',
            'items.productVariant.size',
            'movements' => fn ($query) => $query
                ->with(['store', 'productVariant.product', 'productVariant.color', 'productVariant.size', 'user'])
                ->orderBy('occurred_at')
                ->orderBy('id'),
        ]);

        return view('stock-distribution.show', [
            'distribution' => $stockDistribution,
        ]);
    }

    public function confirm(ConfirmStockDistributionRequest $request, StockDistribution $stockDistribution): RedirectResponse
    {
        Gate::authorize('manage-stock-operations');
        abort_unless(
            $request->user()->canOperateStore($stockDistribution->destination_store_id),
            403,
            'Only destination store staff or a multi-store supervisor can confirm receipt.'
        );

        try {
            $updated = $this->distributionService->confirmReceipt($stockDistribution, $request->validated(), $request->user());
        } catch (\DomainException $e) {
            return back()->withInput()->withErrors(['distribution' => $e->getMessage()]);
        }

        return redirect()
            ->route('stock-distribution.show', $updated)
            ->with('status', "Receipt confirmed for [{$updated->reference_number}]. Destination inventory updated.");
    }

    public function cancel(Request $request, StockDistribution $stockDistribution): RedirectResponse
    {
        Gate::authorize('manage-stock-operations');
        abort_unless(
            $request->user()->canOperateStore($stockDistribution->source_store_id),
            403,
            'Only source store staff or a multi-store supervisor can cancel this transfer.'
        );

        try {
            $updated = $this->distributionService->cancelDistribution($stockDistribution, $request->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['distribution' => $e->getMessage()]);
        }

        return redirect()
            ->route('stock-distribution.show', $updated)
            ->with('status', "Distribution [{$updated->reference_number}] cancelled and stock restored to source store.");
    }
}
