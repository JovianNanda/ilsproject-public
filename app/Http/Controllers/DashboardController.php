<?php

namespace App\Http\Controllers;

use App\Http\Requests\DashboardFilterRequest;
use App\Services\DashboardService;
use App\Services\RestockPriorityService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
        private readonly RestockPriorityService $restockPriorityService
    ) {}

    public function index(DashboardFilterRequest $request): View
    {
        $validated = $request->validated();

        $storeId = isset($validated['store_id']) ? (int) $validated['store_id'] : null;
        $categoryId = isset($validated['category_id']) ? (int) $validated['category_id'] : null;
        $search = $validated['search'] ?? null;

        return view('dashboard.index', [
            'metrics' => $this->dashboardService->getSummaryMetrics(),
            'stores' => $this->dashboardService->getStoreSummaries(),
            'categories' => $this->dashboardService->getCategorySummaries(),
            'inventories' => $this->dashboardService->getFilteredInventories($storeId, $categoryId, $search),
            'recentMovements' => $this->dashboardService->getRecentMovements(),
            'restockSummary' => $this->restockPriorityService->getDashboardPreview($storeId, 6),
            'filters' => [
                'store_id' => $storeId,
                'category_id' => $categoryId,
                'search' => $search,
            ],
        ]);
    }
}
