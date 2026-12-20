<?php

namespace App\Services;

use App\Models\Inventory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class RestockPriorityService
{
    /**
     * Classify an inventory record into the proposal's traffic-light restock priority tiers:
     * - quantity === 0 → High Priority (Red / danger)
     * - quantity === 1 → Medium Priority (Yellow / warning)
     * - quantity === 2 (or custom minimum_stock > 0 && quantity <= minimum_stock) → Low Priority (Green / success)
     *
     * @return array{level: string, label: string, badge: string, deficit: int}
     */
    public static function classifyPriority(Inventory $inventory): array
    {
        $target = max(3, (int) $inventory->minimum_stock);
        $deficit = max(0, $target - $inventory->quantity);

        if ($inventory->quantity === 0) {
            return [
                'level' => 'high',
                'label' => __('ui.priority.high'),
                'badge' => 'danger',
                'deficit' => $deficit,
            ];
        }

        if ($inventory->quantity === 1) {
            return [
                'level' => 'medium',
                'label' => __('ui.priority.medium'),
                'badge' => 'warning',
                'deficit' => $deficit,
            ];
        }

        return [
            'level' => 'low',
            'label' => __('ui.priority.low'),
            'badge' => 'success',
            'deficit' => $deficit,
        ];
    }

    /**
     * Gather summary statistics across active variants matching the 0 / 1 / 2
     * restock priority rules or custom minimum stock thresholds.
     *
     * @return array{high_count: int, medium_count: int, low_count: int, urgent_total: int, healthy_count: int, total_deficit_units: int, monitored_rows: int}
     */
    public function getSummaryStats(?int $storeId = null): array
    {
        $base = Inventory::query()
            ->join('product_variants', 'product_variants.id', '=', 'inventories.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->where('product_variants.is_active', true)
            ->where('products.is_active', true);

        if ($storeId !== null) {
            $base->where('inventories.store_id', $storeId);
        }

        $urgentBase = (clone $base)->where(function (Builder $query): void {
            $query->where('inventories.quantity', '<=', 2)
                ->orWhere(function (Builder $thresholdQuery): void {
                    $thresholdQuery->where('inventories.minimum_stock', '>', 0)
                        ->whereColumn('inventories.quantity', '<=', 'inventories.minimum_stock');
                });
        });

        $high = (clone $urgentBase)
            ->where('inventories.quantity', 0)
            ->count();

        $medium = (clone $urgentBase)
            ->where('inventories.quantity', 1)
            ->count();

        $low = (clone $urgentBase)
            ->where('inventories.quantity', '>=', 2)
            ->count();

        $healthy = (clone $base)
            ->where('inventories.quantity', '>=', 3)
            ->where(function (Builder $query): void {
                $query->where('inventories.minimum_stock', 0)
                    ->orWhereColumn('inventories.quantity', '>', 'inventories.minimum_stock');
            })
            ->count();

        $deficit = (clone $urgentBase)
            ->selectRaw('COALESCE(SUM(CASE WHEN inventories.minimum_stock > 3 THEN inventories.minimum_stock ELSE 3 END - inventories.quantity), 0) as total_deficit')
            ->value('total_deficit');

        $urgentTotal = $high + $medium + $low;

        return [
            'high_count' => $high,
            'medium_count' => $medium,
            'low_count' => $low,
            'urgent_total' => $urgentTotal,
            'healthy_count' => $healthy,
            'total_deficit_units' => (int) ($deficit ?? 0),
            'monitored_rows' => (clone $base)->count(),
        ];
    }

    /**
     * Build the base prioritized query for active variants matching the 0 / 1 / 2
     * rule or custom minimum stock thresholds.
     *
     * @param  array<string, mixed>  $filters
     */
    public function buildPriorityQuery(array $filters): Builder
    {
        $query = Inventory::query()
            ->select('inventories.*')
            ->join('product_variants', 'product_variants.id', '=', 'inventories.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->join('colors', 'colors.id', '=', 'product_variants.color_id')
            ->join('sizes', 'sizes.id', '=', 'product_variants.size_id')
            ->where('product_variants.is_active', true)
            ->where('products.is_active', true)
            ->where(function (Builder $subQuery): void {
                $subQuery->where('inventories.quantity', '<=', 2)
                    ->orWhere(function (Builder $thresholdQuery): void {
                        $thresholdQuery->where('inventories.minimum_stock', '>', 0)
                            ->whereColumn('inventories.quantity', '<=', 'inventories.minimum_stock');
                    });
            })
            ->with([
                'store',
                'productVariant.product.category',
                'productVariant.color',
                'productVariant.size',
            ]);

        if (! empty($filters['store_id'])) {
            $query->where('inventories.store_id', (int) $filters['store_id']);
        }

        if (! empty($filters['category_id'])) {
            $query->where('products.product_category_id', (int) $filters['category_id']);
        }

        $priority = $filters['priority'] ?? 'all';
        if ($priority === 'high') {
            $query->where('inventories.quantity', 0);
        } elseif ($priority === 'medium') {
            $query->where('inventories.quantity', 1);
        } elseif ($priority === 'low') {
            $query->where('inventories.quantity', '>=', 2)
                ->where(function (Builder $lowQuery): void {
                    $lowQuery->where('inventories.quantity', 2)
                        ->orWhere(function (Builder $thresholdQuery): void {
                            $thresholdQuery->where('inventories.minimum_stock', '>', 0)
                                ->whereColumn('inventories.quantity', '<=', 'inventories.minimum_stock');
                        });
                });
        }

        if (! empty($filters['search']) && trim((string) $filters['search']) !== '') {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function (Builder $subQuery) use ($term): void {
                $subQuery->where('product_variants.sku', 'like', $term)
                    ->orWhere('products.name', 'like', $term)
                    ->orWhere('colors.name', 'like', $term)
                    ->orWhere('sizes.name', 'like', $term);
            });
        }

        return $query
            ->orderByRaw('CASE WHEN inventories.quantity = 0 THEN 1 WHEN inventories.quantity = 1 THEN 2 ELSE 3 END ASC')
            ->orderBy('inventories.quantity')
            ->orderByRaw('(CASE WHEN inventories.minimum_stock > 3 THEN inventories.minimum_stock ELSE 3 END - inventories.quantity) DESC')
            ->orderBy('products.name')
            ->orderBy('colors.name')
            ->orderBy('sizes.sort_order');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getPrioritizedStock(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        return $this->buildPriorityQuery($filters)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Inventory>
     */
    public function getForReport(array $filters, int $limit = 1000): Collection
    {
        return $this->buildPriorityQuery($filters)
            ->limit($limit)
            ->get();
    }

    /**
     * @return array{high_count: int, medium_count: int, low_count: int, urgent_total: int, healthy_count: int, total_deficit_units: int, items: Collection<int, Inventory>}
     */
    public function getDashboardPreview(?int $storeId = null, int $limit = 6): array
    {
        $stats = $this->getSummaryStats($storeId);
        $filters = $storeId !== null ? ['store_id' => $storeId] : [];

        $items = $stats['urgent_total'] > 0
            ? $this->buildPriorityQuery($filters)->limit($limit)->get()
            : new Collection;

        return [
            'high_count' => $stats['high_count'],
            'medium_count' => $stats['medium_count'],
            'low_count' => $stats['low_count'],
            'urgent_total' => $stats['urgent_total'],
            'healthy_count' => $stats['healthy_count'],
            'total_deficit_units' => $stats['total_deficit_units'],
            'items' => $items,
        ];
    }
}
