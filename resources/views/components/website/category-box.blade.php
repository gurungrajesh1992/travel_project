@props(['category'])

<a href="{{ route('tours.index', ['category' => $category->slug]) }}"
   class="group block bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden hover:shadow-md transition">
    <div class="h-40 bg-gray-100">
        @if ($category->image)
            <img src="{{ \Illuminate\Support\Facades\Storage::url($category->image) }}" alt="{{ $category->name }}" class="h-full w-full object-cover">
        @else
            <div class="h-full w-full flex items-center justify-center text-gray-400 text-sm">{{ __('No image') }}</div>
        @endif
    </div>

    <div class="p-4">
        <p class="font-semibold text-gray-900 group-hover:text-primary transition">{{ $category->name }}</p>

        @if ($category->description)
            <p class="mt-1 text-sm text-gray-500">{{ \Illuminate\Support\Str::words($category->description, 18, '...') }}</p>
        @endif

        <div class="mt-3 flex items-center justify-between text-sm">
            <span class="text-gray-500">{{ $category->tours_count }} {{ trans_choice('tour|tours', $category->tours_count) }}</span>

            @if ($category->avg_rating)
                <span class="text-amber-400 leading-none" title="{{ __(':rating average rating', ['rating' => number_format($category->avg_rating, 1)]) }}">
                    @for ($i = 1; $i <= 5; $i++)
                        {{ $i <= round($category->avg_rating) ? '★' : '☆' }}
                    @endfor
                </span>
            @else
                <span class="text-xs text-gray-400">{{ __('No ratings yet') }}</span>
            @endif
        </div>
    </div>
</a>
