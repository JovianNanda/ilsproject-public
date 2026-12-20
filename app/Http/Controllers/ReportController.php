<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Http\Requests\Monitoring\ReportFilterRequest;
use App\Models\ProductCategory;
use App\Models\Store;
use App\Services\ReportService;
use App\Services\RestockPriorityService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService
    ) {}

    public function index(ReportFilterRequest $request): View
    {
        Gate::authorize('view-monitoring');

        $validated = $request->validated();
        $reportData = $this->reportService->buildReportData($validated, false);

        return view('reports.index', [
            'report' => $reportData,
            'stores' => Store::query()->active()->orderBy('id')->get(),
            'categories' => ProductCategory::query()->orderBy('id')->get(),
            'movementTypes' => StockMovementType::cases(),
            'filters' => [
                'report_type' => $reportData['report_type'],
                'store_id' => isset($validated['store_id']) ? (int) $validated['store_id'] : null,
                'category_id' => isset($validated['category_id']) ? (int) $validated['category_id'] : null,
                'stock_state' => $validated['stock_state'] ?? 'all',
                'movement_type' => $validated['movement_type'] ?? null,
                'priority' => $validated['priority'] ?? 'all',
                'date_from' => $validated['date_from'] ?? null,
                'date_to' => $validated['date_to'] ?? null,
            ],
        ]);
    }

    public function exportPdf(ReportFilterRequest $request): Response
    {
        Gate::authorize('view-monitoring');

        $validated = $request->validated();
        $reportData = $this->reportService->buildReportData($validated, true);
        $slug = str_replace('_', '-', $reportData['report_type']);
        $filename = "ilsproject-{$slug}-".now()->format('Ymd-His').'.pdf';

        $pdf = Pdf::loadView('reports.pdf.report', [
            'report' => $reportData,
            'generatedBy' => $request->user()?->name ?? 'System',
        ])->setPaper('a4', $reportData['orientation']);

        return $pdf->download($filename);
    }

    public function exportCsv(ReportFilterRequest $request): StreamedResponse
    {
        Gate::authorize('view-monitoring');

        $reportData = $this->reportService->buildReportData($request->validated(), true);
        $slug = str_replace('_', '-', $reportData['report_type']);
        $filename = "ilsproject-{$slug}-".now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($reportData): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM ensures Excel opens Indonesian and special characters cleanly.
            fwrite($handle, "\xEF\xBB\xBF");

            if ($reportData['report_type'] === 'stock_movements') {
                fputcsv($handle, [
                    'Occurred At',
                    'Movement Type',
                    'Store',
                    'SKU',
                    'Model',
                    'Color',
                    'Size',
                    'Before',
                    'Change',
                    'After',
                    'Reference',
                    'User',
                    'Notes',
                ]);

                foreach ($reportData['rows'] as $movement) {
                    $variant = $movement->productVariant;
                    fputcsv($handle, [
                        $movement->occurred_at?->format('Y-m-d H:i:s'),
                        $movement->movementTypeLabel(),
                        $movement->store?->name,
                        $variant?->sku,
                        $variant?->product?->name,
                        $variant?->color?->name,
                        $variant?->size?->name,
                        $movement->quantity_before,
                        $movement->quantity_change,
                        $movement->quantity_after,
                        $movement->referenceNumber() ?? '',
                        $movement->user?->name ?? '',
                        $movement->notes ?? '',
                    ]);
                }
            } elseif ($reportData['report_type'] === 'restock_priority') {
                fputcsv($handle, [
                    'Priority',
                    'SKU',
                    'Model',
                    'Category',
                    'Color',
                    'Size',
                    'Store',
                    'Current Qty',
                    'Minimum Stock',
                    'Deficit',
                ]);

                foreach ($reportData['rows'] as $inventory) {
                    $variant = $inventory->productVariant;
                    $meta = RestockPriorityService::classifyPriority($inventory);
                    fputcsv($handle, [
                        $meta['label'],
                        $variant?->sku,
                        $variant?->product?->name,
                        $variant?->product?->category?->name,
                        $variant?->color?->name,
                        $variant?->size?->name,
                        $inventory->store?->name,
                        $inventory->quantity,
                        $inventory->minimum_stock,
                        $meta['deficit'],
                    ]);
                }
            } else {
                fputcsv($handle, [
                    'SKU',
                    'Model',
                    'Category',
                    'Color',
                    'Size',
                    'Store',
                    'Quantity',
                    'Minimum Stock',
                    'Status',
                ]);

                foreach ($reportData['rows'] as $inventory) {
                    $variant = $inventory->productVariant;
                    $isOut = $inventory->quantity === 0;
                    $isLow = $inventory->minimum_stock > 0 && $inventory->quantity <= $inventory->minimum_stock;
                    $status = $isOut ? 'Out of Stock' : ($isLow ? 'Low Stock' : 'Available');

                    fputcsv($handle, [
                        $variant?->sku,
                        $variant?->product?->name,
                        $variant?->product?->category?->name,
                        $variant?->color?->name,
                        $variant?->size?->name,
                        $inventory->store?->name,
                        $inventory->quantity,
                        $inventory->minimum_stock,
                        $status,
                    ]);
                }
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
