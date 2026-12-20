<?php

namespace App\Http\Controllers;

use App\Http\Requests\Monitoring\RestockPriorityFilterRequest;
use App\Models\ProductCategory;
use App\Models\Store;
use App\Services\RestockPriorityService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RestockPriorityController extends Controller
{
    public function __construct(
        private readonly RestockPriorityService $restockPriorityService
    ) {}

    public function index(RestockPriorityFilterRequest $request): View
    {
        Gate::authorize('view-monitoring');

        $validated = $request->validated();
        $storeId = isset($validated['store_id']) ? (int) $validated['store_id'] : null;

        return view('restock-priority.index', [
            'stats' => $this->restockPriorityService->getSummaryStats($storeId),
            'items' => $this->restockPriorityService->getPrioritizedStock($validated),
            'stores' => Store::query()->active()->orderBy('id')->get(),
            'categories' => ProductCategory::query()->orderBy('id')->get(),
            'filters' => [
                'store_id' => $storeId,
                'category_id' => isset($validated['category_id']) ? (int) $validated['category_id'] : null,
                'priority' => $validated['priority'] ?? 'all',
                'search' => $validated['search'] ?? null,
            ],
        ]);
    }
}
