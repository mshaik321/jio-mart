<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\CategoryTree;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        $this->authorize('categories.view');

        $tree = CategoryTree::load();
        $categories = $tree->ordered();

        return view('admin.categories.index', compact('categories', 'tree'));
    }

    public function create()
    {
        $this->authorize('categories.create');

        $parentOptions = CategoryTree::load()->options();

        return view('admin.categories.create', compact('parentOptions'));
    }

    public function store(Request $request)
    {
        $this->authorize('categories.create');

        $data = $this->validated($request);
        $translations = Arr::pull($data, 'translations', []);
        $data['slug'] = Str::slug($data['name']).'-'.Str::random(5);

        Category::create($data)->saveTranslations($translations);

        return redirect()->route('admin.categories.index')->with('status', 'Category created.');
    }

    public function edit(Category $category)
    {
        $this->authorize('categories.update');

        $parentOptions = CategoryTree::load()->options(withoutBranchOf: $category);
        $category->load('translations');

        return view('admin.categories.edit', compact('category', 'parentOptions'));
    }

    public function update(Request $request, Category $category)
    {
        $this->authorize('categories.update');

        $data = $this->validated($request, $category);
        $translations = Arr::pull($data, 'translations', []);
        $category->update($data);
        $category->saveTranslations($translations);

        return redirect()->route('admin.categories.index')->with('status', 'Category updated.');
    }

    public function destroy(Category $category)
    {
        $this->authorize('categories.delete');

        // Deleting a parent would leave its subcategories pointing at a deleted category, hidden from the shop.
        if ($category->children()->exists()) {
            return back()->withErrors(['category' => 'This category has subcategories. Move or delete them first.']);
        }

        $category->delete();

        return redirect()->route('admin.categories.index')->with('status', 'Category deleted.');
    }

    /**
     * @return array{parent_id?: string|null, name: string, description?: string|null, is_active: bool, sort_order: int, translations?: array<string, array<string, string|null>>}
     */
    private function validated(Request $request, ?Category $category = null): array
    {
        // A category can't sit inside itself or one of its own subcategories; that would make a loop.
        $ownBranchIds = $category ? CategoryTree::load()->branchIds($category->id)->all() : [];

        $data = $request->validate([
            'parent_id' => ['nullable', Rule::exists('categories', 'id')->withoutTrashed(), Rule::notIn($ownBranchIds)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'translations' => ['nullable', 'array:'.implode(',', Category::translationLocales())],
            'translations.*.name' => ['nullable', 'string', 'max:255'],
            'translations.*.description' => ['nullable', 'string'],
        ], [
            'parent_id.not_in' => "A category can't be placed inside itself or one of its own subcategories.",
        ]);

        // An unchecked "Active" box isn't submitted; treat its absence as false so categories can be deactivated.
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
