@php($old = fn ($field, $default = '') => old($field, $category->{$field} ?? $default))

<div>
    <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
    <input type="text" name="name" value="{{ $old('name') }}" class="w-full rounded-md border-gray-300 text-sm" required>
</div>

<div>
    <label class="block text-sm font-medium text-gray-700 mb-1">Parent Category</label>
    <select name="parent_id" class="w-full rounded-md border-gray-300 text-sm">
        <option value="">— None (top-level) —</option>
        @foreach($parentOptions as $parentId => $parentPath)
            <option value="{{ $parentId }}" @selected((string) $old('parent_id') === (string) $parentId)>{{ $parentPath }}</option>
        @endforeach
    </select>
    <p class="mt-1 text-xs text-gray-500">Pick any category to put this one inside it, e.g. Bikes › Honda to add Scooty under Honda.</p>
</div>

<div>
    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
    <textarea name="description" rows="3" class="w-full rounded-md border-gray-300 text-sm">{{ $old('description') }}</textarea>
</div>

@include('admin.partials._translations', [
    'translatable' => $category ?? null,
    'fields' => [
        'name' => ['Name', 'text'],
        'description' => ['Description', 'textarea'],
    ],
])

<div>
    <label class="block text-sm font-medium text-gray-700 mb-1">Sort Order</label>
    <input type="number" name="sort_order" value="{{ $old('sort_order', 0) }}" class="w-full rounded-md border-gray-300 text-sm">
</div>

<label class="flex items-center gap-2 text-sm text-gray-700">
    <input type="checkbox" name="is_active" value="1" @checked($old('is_active', true)) class="rounded border-gray-300 text-brand-700">
    Active
</label>
