<?php

namespace App\Http\Controllers;

use App\Http\Requests\Products\StoreProductRequest;
use App\Http\Requests\Products\UpdateProductRequest;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\ProductCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductCatalogService $catalogService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('manage-products');

        $categoryId = $request->filled('category_id') ? $request->integer('category_id') : null;
        $search = $request->string('search')->toString() ?: null;
        $status = $request->string('status')->toString() ?: null;

        return view('products.index', [
            'products' => $this->catalogService->listProducts($categoryId, $search, $status),
            'categories' => ProductCategory::query()->orderBy('id')->get(),
            'filters' => [
                'category_id' => $categoryId,
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Product::class);

        return view('products.create', [
            'categories' => ProductCategory::query()->orderBy('id')->get(),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        Gate::authorize('create', Product::class);

        $product = $this->catalogService->createProduct($request->validated());

        return redirect()
            ->route('products.show', $product)
            ->with('status', "Product model [{$product->name}] created. Generate valid color and size variants below.");
    }

    public function show(Product $product): View
    {
        Gate::authorize('manage-products');

        return view('products.show', $this->catalogService->getProductDetail($product));
    }

    public function edit(Product $product): View
    {
        Gate::authorize('update', $product);

        return view('products.edit', [
            'product' => $product->load('category'),
            'categories' => ProductCategory::query()->orderBy('id')->get(),
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $updated = $this->catalogService->updateProduct($product, $request->validated());

        return redirect()
            ->route('products.show', $updated)
            ->with('status', "Product model [{$updated->name}] updated successfully.");
    }

    public function toggleStatus(Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $updated = $this->catalogService->toggleProductStatus($product);
        $label = $updated->is_active ? __('ui.status.activated') : __('ui.status.deactivated');

        return redirect()
            ->route('products.index')
            ->with('status', __('ui.messages.product_status_updated', ['name' => $updated->name, 'status' => $label]));
    }

    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        $name = $product->name;

        try {
            $this->catalogService->deleteProduct($product);
        } catch (\DomainException $e) {
            return back()->withErrors(['product' => $e->getMessage()]);
        }

        return redirect()
            ->route('products.index')
            ->with('status', __('ui.messages.product_deleted', ['name' => $name]));
    }
}
