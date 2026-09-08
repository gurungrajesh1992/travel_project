<x-website-layout :title="__('Explore Trek')">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <h1 class="text-3xl font-bold text-gray-900">{{ __('Explore Trek') }}</h1>
        <p class="mt-2 text-gray-600 max-w-2xl">{{ __('Browse all our trekking categories.') }}</p>

        @if ($categories->isEmpty())
            <p class="mt-10 text-gray-500">{{ __('No trek categories listed yet — check back soon.') }}</p>
        @else
            <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($categories as $category)
                    <x-website.category-box :category="$category" />
                @endforeach
            </div>

            <div class="mt-8">
                <x-ui.pagination-links :paginator="$categories" />
            </div>
        @endif
    </div>
</x-website-layout>
