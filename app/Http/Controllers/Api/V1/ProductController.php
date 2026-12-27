<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Support\CategoryTree;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query()
            ->where('status', ProductStatus::Active)
            ->with(['category', 'brand', 'unit', 'primaryImage', 'translations', 'variants' => fn ($q) => $q->where('is_active', true)->with('inventories')]);

        if ($term = $request->query('q')) {
            $query->matchingTerm((string) $term);
        }

        if ($categoryId = $request->integer('category_id')) {
            // A category's products include those filed under any active subcategory beneath it.
            $query->whereIn('category_id', CategoryTree::load()->branchIds($categoryId, activeOnly: true));
        }

        // A fixed order keeps page-by-page loading (the app's infinite scroll) from repeating or skipping products.
        $products = $query->orderBy('sort_order')->orderBy('id')->paginate((int) $request->query('per_page', 20));

        return ProductResource::collection($products);
    }

    public function show(Product $product)
    {
        abort_unless($product->status === ProductStatus::Active, 404);

        $product->load(['category', 'brand', 'unit', 'primaryImage', 'images', 'translations', 'variants' => fn ($q) => $q->where('is_active', true)->with('inventories')]);

        return new ProductResource($product);
    }
}
