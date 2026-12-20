<?php

namespace App\Services;

use App\Models\StockMovement;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class StockHistoryService
{
    /**
     * Build the base filterable stock movement ledger query.
     *
     * @param  array<string, mixed>  $filters
     */
    public function buildHistoryQuery(array $filters): Builder
    {
        $query = StockMovement::query()
            ->select('stock_movements.*')
            ->join('product_variants', 'product_variants.id', '=', 'stock_movements.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->with([
                'store',
                'productVariant.product.category',
                'productVariant.color',
                'productVariant.size',
                'user',
                'reference',
            ]);

        if (! empty($filters['store_id'])) {
            $query->where('stock_movements.store_id', (int) $filters['store_id']);
        }

        if (! empty($filters['category_id'])) {
            $query->where('products.product_category_id', (int) $filters['category_id']);
        }

        if (! empty($filters['movement_type'])) {
            $query->where('stock_movements.movement_type', (string) $filters['movement_type']);
        }

        if (! empty($filters['user_id'])) {
            $query->where('stock_movements.user_id', (int) $filters['user_id']);
        }

        if (! empty($filters['date_from'])) {
            $query->where('stock_movements.occurred_at', '>=', Carbon::parse((string) $filters['date_from'])->startOfDay());
        }

        if (! empty($filters['date_to'])) {
            $query->where('stock_movements.occurred_at', '<=', Carbon::parse((string) $filters['date_to'])->endOfDay());
        }

        if (! empty($filters['search']) && trim((string) $filters['search']) !== '') {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function (Builder $subQuery) use ($term): void {
                $subQuery->where('product_variants.sku', 'like', $term)
                    ->orWhere('products.name', 'like', $term)
                    ->orWhere('stock_movements.notes', 'like', $term);
            });
        }

        return $query
            ->orderByDesc('stock_movements.occurred_at')
            ->orderByDesc('stock_movements.id');
    }

    /**
     * Gather inflow, outflow, and net change metrics over the filtered scope.
     *
     * @param  array<string, mixed>  $filters
     * @return array{total_movements: int, total_inflow: int, total_outflow: int, net_change: int}
     */
    public function getSummaryStats(array $filters): array
    {
        $base = StockMovement::query()
            ->join('product_variants', 'product_variants.id', '=', 'stock_movements.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id');

        if (! empty($filters['store_id'])) {
            $base->where('stock_movements.store_id', (int) $filters['store_id']);
        }

        if (! empty($filters['category_id'])) {
            $base->where('products.product_category_id', (int) $filters['category_id']);
        }

        if (! empty($filters['movement_type'])) {
            $base->where('stock_movements.movement_type', (string) $filters['movement_type']);
        }

        if (! empty($filters['user_id'])) {
            $base->where('stock_movements.user_id', (int) $filters['user_id']);
        }

        if (! empty($filters['date_from'])) {
            $base->where('stock_movements.occurred_at', '>=', Carbon::parse((string) $filters['date_from'])->startOfDay());
        }

        if (! empty($filters['date_to'])) {
            $base->where('stock_movements.occurred_at', '<=', Carbon::parse((string) $filters['date_to'])->endOfDay());
        }

        if (! empty($filters['search']) && trim((string) $filters['search']) !== '') {
            $term = '%'.trim((string) $filters['search']).'%';
            $base->where(function (Builder $subQuery) use ($term): void {
                $subQuery->where('product_variants.sku', 'like', $term)
                    ->orWhere('products.name', 'like', $term)
                    ->orWhere('stock_movements.notes', 'like', $term);
            });
        }

        $totalMovements = (clone $base)->count();
        $inflow = (int) (clone $base)->where('stock_movements.quantity_change', '>', 0)->sum('stock_movements.quantity_change');
        $outflow = (int) abs((int) (clone $base)->where('stock_movements.quantity_change', '<', 0)->sum('stock_movements.quantity_change'));

        return [
            'total_movements' => $totalMovements,
            'total_inflow' => $inflow,
            'total_outflow' => $outflow,
            'net_change' => $inflow - $outflow,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getHistory(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        return $this->buildHistoryQuery($filters)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, StockMovement>
     */
    public function getForReport(array $filters, int $limit = 1000): Collection
    {
        return $this->buildHistoryQuery($filters)
            ->limit($limit)
            ->get();
    }
}
