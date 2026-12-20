<?php

namespace App\Http\Controllers;

use App\Enums\StockOpnameStatus;
use App\Http\Requests\Inventory\StockOpnameFilterRequest;
use App\Http\Requests\Inventory\StoreStockOpnameRequest;
use App\Models\StockOpname;
use App\Models\Store;
use App\Services\StockOpnameService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StockOpnameController extends Controller
{
    public function __construct(
        private readonly StockOpnameService $opnameService
    ) {}

    public function index(StockOpnameFilterRequest $request): View
    {
        Gate::authorize('manage-stock-operations');

        $validated = $request->validated();
        $storeId = isset($validated['store_id']) ? (int) $validated['store_id'] : null;

        return view('stock-opname.index', [
            'stats' => $this->opnameService->getSummaryStats($storeId),
            'opnames' => $this->opnameService->listOpnames($validated),
            'stores' => Store::query()->active()->orderBy('id')->get(),
            'statuses' => StockOpnameStatus::cases(),
            'filters' => [
                'store_id' => $storeId,
                'status' => $validated['status'] ?? null,
                'date_from' => $validated['date_from'] ?? null,
                'date_to' => $validated['date_to'] ?? null,
                'search' => $validated['search'] ?? null,
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('manage-stock-operations');

        $options = $this->opnameService->getFormOptions();

        return view('stock-opname.create', [
            'stores' => $options['stores'],
            'variants' => $options['variants'],
            'stockMap' => $options['stock_map'],
        ]);
    }

    public function store(StoreStockOpnameRequest $request): RedirectResponse
    {
        Gate::authorize('manage-stock-operations');

        $validated = $request->validated();
        abort_unless(
            $request->user()->canOperateStore((int) $validated['store_id']),
            403,
            'You can only create stock opname sessions for your assigned store.'
        );

        try {
            $opname = $this->opnameService->createOpname($validated, $request->user());
        } catch (\DomainException $e) {
            return back()->withInput()->withErrors(['opname' => $e->getMessage()]);
        }

        return redirect()
            ->route('stock-opname.show', $opname)
            ->with('status', "Stock opname draft [{$opname->reference_number}] saved. Review discrepancies below before finalizing.");
    }

    public function show(StockOpname $stockOpname): View
    {
        Gate::authorize('manage-stock-operations');

        $stockOpname->load([
            'store',
            'conductor',
            'items.productVariant.product.category',
            'items.productVariant.color',
            'items.productVariant.size',
            'movements' => fn ($query) => $query
                ->with(['store', 'productVariant.product', 'productVariant.color', 'productVariant.size', 'user'])
                ->orderBy('occurred_at')
                ->orderBy('id'),
        ]);

        return view('stock-opname.show', [
            'opname' => $stockOpname,
        ]);
    }

    public function finalize(StockOpname $stockOpname): RedirectResponse
    {
        Gate::authorize('manage-stock-operations');
        abort_unless(
            request()->user()->canOperateStore($stockOpname->store_id),
            403,
            'You can only finalize stock opname sessions for your assigned store.'
        );

        try {
            $updated = $this->opnameService->finalizeOpname($stockOpname, request()->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['opname' => $e->getMessage()]);
        }

        return redirect()
            ->route('stock-opname.show', $updated)
            ->with('status', "Stock opname [{$updated->reference_number}] finalized and inventory balances reconciled.");
    }

    public function cancel(StockOpname $stockOpname): RedirectResponse
    {
        Gate::authorize('manage-stock-operations');
        abort_unless(
            request()->user()->canOperateStore($stockOpname->store_id),
            403,
            'You can only cancel stock opname sessions for your assigned store.'
        );

        try {
            $updated = $this->opnameService->cancelOpname($stockOpname);
        } catch (\DomainException $e) {
            return back()->withErrors(['opname' => $e->getMessage()]);
        }

        return redirect()
            ->route('stock-opname.show', $updated)
            ->with('status', "Stock opname draft [{$updated->reference_number}] cancelled without changing inventory.");
    }

    public function countSheetPdf(Request $request): Response
    {
        Gate::authorize('manage-stock-operations');

        $validated = $request->validate([
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
        ]);

        $storeId = isset($validated['store_id'])
            ? (int) $validated['store_id']
            : $request->user()->store_id;

        if ($storeId !== null) {
            abort_unless(
                $request->user()->canOperateStore($storeId),
                403,
                'You can only print count sheets for your assigned store.'
            );
        }

        $sheet = $this->opnameService->getCountSheetData(
            $storeId,
            isset($validated['category_id']) ? (int) $validated['category_id'] : null,
        );

        $filename = 'ilsproject-opname-count-sheet-'.strtolower($sheet['store']->code).'-'.now()->format('Ymd').'.pdf';

        $pdf = Pdf::loadView('stock-opname.pdf.count-sheet', [
            'sheet' => $sheet,
            'generatedBy' => $request->user()?->name ?? 'Staff',
        ])->setPaper('a4', 'portrait');

        return $pdf->download($filename);
    }

    public function exportPdf(StockOpname $stockOpname): Response
    {
        Gate::authorize('manage-stock-operations');

        $stockOpname->load([
            'store',
            'conductor',
            'items.productVariant.product.category',
            'items.productVariant.color',
            'items.productVariant.size',
        ]);

        $filename = 'ilsproject-opname-'.$stockOpname->reference_number.'.pdf';

        $pdf = Pdf::loadView('stock-opname.pdf.session', [
            'opname' => $stockOpname,
            'generatedAt' => now(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download($filename);
    }
}
