<?php

namespace App\Support;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;

/**
 * All categories held in memory, so parent/subcategory chains of any depth
 * (Bikes › Honda › Scooty) can be walked without one query per level.
 *
 * A category whose parent is missing (soft-deleted) is treated as top level,
 * so it stays visible in admin instead of vanishing from the tree.
 */
class CategoryTree
{
    private const TOP_LEVEL = 0;

    /** @var Collection<int, Category> */
    private Collection $categoriesById;

    /** @var Collection<int, Collection<int, Category>> */
    private Collection $childrenByParentId;

    /**
     * @param  Collection<int, Category>  $categories  already in the order siblings should be listed
     */
    public function __construct(Collection $categories)
    {
        $this->categoriesById = $categories->keyBy('id');
        $this->childrenByParentId = $categories->groupBy(
            fn (Category $category): int => $category->parent_id !== null && $this->categoriesById->has($category->parent_id)
                ? $category->parent_id
                : self::TOP_LEVEL
        );
    }

    public static function load(): self
    {
        return new self(Category::query()->orderBy('sort_order')->orderBy('name')->get());
    }

    /**
     * @return Collection<int, Category>
     */
    public function childrenOf(int $categoryId): Collection
    {
        return $this->childrenByParentId->get($categoryId, new Collection);
    }

    /**
     * Every category with each parent followed by its subcategories,
     * optionally leaving out one category and everything beneath it.
     *
     * @return Collection<int, Category>
     */
    public function ordered(?Category $withoutBranchOf = null): Collection
    {
        $skippedIds = $withoutBranchOf ? array_flip($this->branchIds($withoutBranchOf->id)->all()) : [];
        $ordered = [];
        $pending = $this->childrenOf(self::TOP_LEVEL)->reverse()->all();

        while ($category = array_pop($pending)) {
            if (isset($ordered[$category->id]) || isset($skippedIds[$category->id])) {
                continue;
            }

            $ordered[$category->id] = $category;
            array_push($pending, ...$this->childrenOf($category->id)->reverse()->all());
        }

        // Categories caught in a parent loop are unreachable from the top level; list them last rather than hide them.
        foreach ($this->categoriesById as $id => $category) {
            if (! isset($ordered[$id]) && ! isset($skippedIds[$id])) {
                $ordered[$id] = $category;
            }
        }

        return new Collection(array_values($ordered));
    }

    /**
     * Category id => "Bikes › Honda › Scooty" labels, in tree order, for select boxes.
     *
     * @return BaseCollection<int, string>
     */
    public function options(?Category $withoutBranchOf = null): BaseCollection
    {
        return $this->ordered($withoutBranchOf)
            ->mapWithKeys(fn (Category $category): array => [$category->id => $this->pathOf($category)])
            ->toBase();
    }

    /**
     * The category's parents, top level first, not including the category itself.
     *
     * @return Collection<int, Category>
     */
    public function ancestorsOf(Category $category): Collection
    {
        $ancestors = [];
        $seenIds = [$category->id => true];
        $parentId = $category->parent_id;

        while ($parentId !== null && ($parent = $this->categoriesById->get($parentId)) && ! isset($seenIds[$parent->id])) {
            array_unshift($ancestors, $parent);
            $seenIds[$parent->id] = true;
            $parentId = $parent->parent_id;
        }

        return new Collection($ancestors);
    }

    public function pathOf(Category $category): string
    {
        return $this->ancestorsOf($category)->push($category)->pluck('name')->implode(' › ');
    }

    public function depthOf(Category $category): int
    {
        return $this->ancestorsOf($category)->count();
    }

    /**
     * The category's id plus the ids of every subcategory beneath it, at any depth.
     * With $activeOnly, an inactive subcategory and everything under it are left out.
     *
     * @return BaseCollection<int, int>
     */
    public function branchIds(int $categoryId, bool $activeOnly = false): BaseCollection
    {
        $branchIds = [];
        $pending = [$categoryId];

        while ($pending !== []) {
            $id = array_pop($pending);

            if (isset($branchIds[$id])) {
                continue;
            }

            $branchIds[$id] = $id;

            foreach ($this->childrenOf($id) as $child) {
                if (! $activeOnly || $child->is_active) {
                    $pending[] = $child->id;
                }
            }
        }

        return collect(array_values($branchIds));
    }
}
