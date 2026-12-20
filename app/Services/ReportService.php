<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\ProductCategory;
use App\Models\Store;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class ReportService
{
    public function __construct(
        private readonly StockOverviewService $stockOverviewService,
        private readonly StockHistoryService $stockHistoryService,
        private readonly RestockPriorityService $restockPriorityService
    ) {}

    /**
     * Build shared report payload for both web preview and PDF export.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     report_type: string,
     *     title: string,
     *     subtitle: string,
     *     orientation: string,
     *     generated_at: Carbon,
     *     filter_labels: array<string, string>,
     *     stats: array<string, int>,
     *     store_summaries: Collection<int, Store>,
     *     rows: LengthAwarePaginator|Collection<int, mixed>
     * }
     */
    public function buildReportData(array $filters, bool $forPdf = false): array
    {
        $reportType = (string) ($filters['report_type'] ?? 'stock_summary');
        $storeId = ! empty($filters['store_id']) ? (int) $filters['store_id'] : null;

        $filterLabels = $this->resolveFilterLabels($filters, $reportType);

        if ($reportType === 'stock_movements') {
            return [
                'report_type' => 'stock_movements',
                'title' => __('ui.reports.movements_title'),
                'subtitle' => __('ui.reports.movements_subtitle'),
                'orientation' => 'landscape',
                'generated_at' => now(),
                'filter_labels' => $filterLabels,
                'stats' => $this->stockHistoryService->getSummaryStats($filters),
                'store_summaries' => new Collection,
                'rows' => $forPdf
                    ? $this->stockHistoryService->getForReport($filters)
                    : $this->stockHistoryService->getHistory($filters, 20),
            ];
        }

        if ($reportType === 'restock_priority') {
            return [
                'report_type' => 'restock_priority',
                'title' => __('ui.reports.restock_title'),
                'subtitle' => __('ui.reports.restock_subtitle'),
                'orientation' => 'portrait',
                'generated_at' => now(),
                'filter_labels' => $filterLabels,
                'stats' => $this->restockPriorityService->getSummaryStats($storeId),
                'store_summaries' => new Collection,
                'rows' => $forPdf
                    ? $this->restockPriorityService->getForReport($filters)
                    : $this->restockPriorityService->getPrioritizedStock($filters, 20),
            ];
        }

        $storeSummaries = Store::query()
            ->active()
            ->when($storeId !== null, fn ($query) => $query->where('id', $storeId))
            ->withCount('inventories')
            ->withSum('inventories', 'quantity')
            ->orderBy('id')
            ->get();

        $rows = $forPdf
            ? $this->stockOverviewService->getFilteredStock($filters, 1000)->getCollection()
            : $this->stockOverviewService->getFilteredStock($filters, 20);

        return [
            'report_type' => 'stock_summary',
            'title' => __('ui.reports.summary_title'),
            'subtitle' => __('ui.reports.summary_subtitle'),
            'orientation' => 'portrait',
            'generated_at' => now(),
            'filter_labels' => $filterLabels,
            'stats' => $this->stockOverviewService->getOverviewStats($storeId),
            'store_summaries' => $storeSummaries,
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, string>
     */
    private function resolveFilterLabels(array $filters, string $reportType): array
    {
        $storeName = __('ui.filters.all_stores');
        if (! empty($filters['store_id'])) {
            $storeName = Store::query()->whereKey((int) $filters['store_id'])->value('name') ?? __('ui.filters.all_stores');
        }

        $categoryName = __('ui.filters.all_categories');
        if (! empty($filters['category_id'])) {
            $categoryName = ProductCategory::query()->whereKey((int) $filters['category_id'])->value('name') ?? __('ui.filters.all_categories');
        }

        $labels = [
            __('ui.table.store') => $storeName,
            __('ui.table.category') => $categoryName,
        ];

        if ($reportType === 'stock_summary') {
            $state = (string) ($filters['stock_state'] ?? 'all');
            $labels[__('ui.filters.stock_state')] = match ($state) {
                'zero' => __('ui.filters.state_zero'),
                'low' => __('ui.filters.state_low'),
                'available' => __('ui.filters.state_available'),
                default => __('ui.filters.all_states'),
            };
        } elseif ($reportType === 'restock_priority') {
            $priority = (string) ($filters['priority'] ?? 'all');
            $labels[__('ui.filters.priority_level')] = match ($priority) {
                'high' => __('ui.priority.high_option'),
                'medium' => __('ui.priority.medium_option'),
                'low' => __('ui.priority.low_option'),
                default => __('ui.priority.all_option'),
            };
        } elseif ($reportType === 'stock_movements') {
            $movementType = ! empty($filters['movement_type'])
                ? StockMovementType::tryFrom((string) $filters['movement_type'])?->label() ?? (string) $filters['movement_type']
                : __('ui.filters.all_types');
            $labels[__('ui.filters.movement_type')] = $movementType;

            $from = ! empty($filters['date_from']) ? Carbon::parse((string) $filters['date_from'])->format('d M Y') : __('ui.reports.date_start');
            $to = ! empty($filters['date_to']) ? Carbon::parse((string) $filters['date_to'])->format('d M Y') : __('ui.reports.date_today');
            $labels[__('ui.reports.date_range')] = "{$from} — {$to}";
        }

        return $labels;
    }
}
