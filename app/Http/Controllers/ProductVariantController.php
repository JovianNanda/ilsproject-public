<?php

namespace App\Http\Controllers;

use App\Http\Requests\Products\StoreProductVariantsRequest;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\ProductCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ProductVariantController extends Controller
{
    public function __construct(
        private readonly ProductCatalogService $catalogService
    ) {}

    public function store(StoreProductVariantsRequest $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $validated = $request->validated();
        $result = $this->catalogService->generateVariants(
            $product,
            $validated['color_ids'],
            $validated['size_ids']
        );

        $message = "Generated {$result['created']} new variant(s) and initialized zero-stock store records";
        if ($result['skipped'] > 0) {
            $message .= " ({$result['skipped']} existing combination(s) skipped)";
        }

        return redirect()
            ->route('products.show', $product)
            ->with('status', "{$message}.");
    }

    public function toggleStatus(ProductVariant $variant): RedirectResponse
    {
        Gate::authorize('manage-products');

        $updated = $this->catalogService->toggleVariantStatus($variant);
        $label = $updated->is_active ? 'activated' : 'deactivated';

        return redirect()
            ->route('products.show', $variant->product_id)
            ->with('status', "Variant [{$updated->sku}] has been {$label}.");
    }

    public function destroy(ProductVariant $variant): RedirectResponse
    {
        Gate::authorize('manage-products');

        $productId = $variant->product_id;
        $sku = $variant->sku;

        try {
            $this->catalogService->deleteVariant($variant);
        } catch (\DomainException $e) {
            return redirect()
                ->route('products.show', $productId)
                ->withErrors(['variant' => $e->getMessage()]);
        }

        return redirect()
            ->route('products.show', $productId)
            ->with('status', "Variant [{$sku}] and its empty inventory rows have been removed.");
    }
}
