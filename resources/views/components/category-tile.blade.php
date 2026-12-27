@props(['category'])

<a href="{{ route('categories.show', $category->slug) }}" wire:navigate {{ $attributes->merge(['class' => 'group rounded-xl border border-gray-200 bg-white p-2 sm:p-3 text-center transition-shadow hover:shadow-md']) }}>
    <div class="aspect-square overflow-hidden rounded-lg bg-brand-50">
        @if($category->imageUrl())
            <img src="{{ $category->imageUrl() }}" alt="" loading="lazy" width="600" height="600" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105">
        @else
            <div class="flex h-full items-center justify-center text-2xl font-bold text-brand-700">{{ mb_substr($category->translated('name'), 0, 1) }}</div>
        @endif
    </div>
    <p class="mt-2 text-xs sm:text-sm font-semibold leading-tight text-gray-800 group-hover:text-brand-800">{{ $category->translated('name') }}</p>
    @if($category->alternateTranslated('name'))
        <p class="text-[11px] leading-tight text-gray-500">{{ $category->alternateTranslated('name') }}</p>
    @endif
</a>
