{{-- Breadcrumb links for a category's parents, top level first (Bikes / Honda). --}}
@foreach($trail as $trailCategory)
    <span class="mx-1">/</span>
    @if($trailCategory->is_active)
        <a href="{{ route('categories.show', $trailCategory->slug) }}" wire:navigate class="hover:text-brand-800">{{ $trailCategory->translated('name') }}</a>
    @else
        <span>{{ $trailCategory->translated('name') }}</span>
    @endif
@endforeach
