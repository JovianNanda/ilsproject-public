<?php

namespace App\Http\Controllers;

use App\Http\Requests\Products\StoreCategoryRequest;
use App\Http\Requests\Products\StoreColorRequest;
use App\Http\Requests\Products\StoreSizeRequest;
use App\Models\Color;
use App\Models\ProductCategory;
use App\Models\Size;
use App\Services\ProductCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CatalogAttributeController extends Controller
{
    public function __construct(
        private readonly ProductCatalogService $catalogService
    ) {}

    public function index(): View
    {
        Gate::authorize('manage-products');

        return view('products.attributes', [
            'categories' => ProductCategory::query()->withCount('products')->orderBy('id')->get(),
            'colors' => Color::query()->withCount('variants')->orderBy('name')->get(),
            'sizes' => Size::query()->withCount('variants')->ordered()->get(),
        ]);
    }

    public function storeCategory(StoreCategoryRequest $request): RedirectResponse
    {
        Gate::authorize('manage-products');

        $category = $this->catalogService->createCategory($request->validated());

        return redirect()
            ->route('catalog-attributes.index')
            ->with('status', "Category [{$category->name}] added.");
    }

    public function storeColor(StoreColorRequest $request): RedirectResponse
    {
        Gate::authorize('manage-products');

        $color = $this->catalogService->createColor($request->validated());

        return redirect()
            ->route('catalog-attributes.index')
            ->with('status', "Color [{$color->name}] added.");
    }

    public function storeSize(StoreSizeRequest $request): RedirectResponse
    {
        Gate::authorize('manage-products');

        $size = $this->catalogService->createSize($request->validated());

        return redirect()
            ->route('catalog-attributes.index')
            ->with('status', "Size [{$size->name}] added.");
    }
}
