<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ProductVariant;
use App\Support\CategoryTree;
use App\Support\ProductFilters;

class CategoryController extends Controller
{
    public function show(Category $category)
    {
        abort_unless($category->is_active, 404);

        $category->load('translations');

        $tree = CategoryTree::load();
        $trail = $tree->ancestorsOf($category)->load('translations');
        $subcategories = $tree->childrenOf($category->id)->where('is_active', true)->values()->load('translations');

        // Products filed under any active subcategory, however deep, also belong on this page.
        $categoryIds = $tree->branchIds($category->id, activeOnly: true);

        $query = ProductVariant::query()
            ->listable()
            ->whereHas('product', fn ($q) => $q->whereIn('category_id', $categoryIds))
            ->with('product.brand');

        $query = app(ProductFilters::class)->apply($query, request());

        $variants = $query->paginate(24)->withQueryString();

        $brands = Brand::query()
            ->whereHas('products', fn ($q) => $q->whereIn('category_id', $categoryIds))
            ->orderBy('name')
            ->get();

        return view('storefront.categories.show', compact('category', 'trail', 'subcategories', 'variants', 'brands'));
    }
}
