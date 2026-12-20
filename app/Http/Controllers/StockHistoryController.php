<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Http\Requests\Monitoring\StockHistoryFilterRequest;
use App\Models\Store;
use App\Models\User;
use App\Services\StockHistoryService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StockHistoryController extends Controller
{
    public function __construct(
        private readonly StockHistoryService $stockHistoryService
    ) {}

    public function index(StockHistoryFilterRequest $request): View
    {
        Gate::authorize('view-monitoring');

        $validated = $request->validated();

        return view('stock-history.index', [
            'stats' => $this->stockHistoryService->getSummaryStats($validated),
            'movements' => $this->stockHistoryService->getHistory($validated),
            'stores' => Store::query()->active()->orderBy('id')->get(),
            'movementTypes' => StockMovementType::cases(),
            'users' => User::query()->orderBy('name')->get(),
            'filters' => [
                'store_id' => isset($validated['store_id']) ? (int) $validated['store_id'] : null,
                'movement_type' => $validated['movement_type'] ?? null,
                'user_id' => isset($validated['user_id']) ? (int) $validated['user_id'] : null,
                'date_from' => $validated['date_from'] ?? null,
                'date_to' => $validated['date_to'] ?? null,
                'search' => $validated['search'] ?? null,
            ],
        ]);
    }
}
