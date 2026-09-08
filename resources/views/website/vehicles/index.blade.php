<x-website-layout :title="__('Vehicle Rentals')">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <h1 class="text-2xl font-bold text-gray-900 mb-2">{{ __('Vehicle Rentals') }}</h1>
        <p class="text-gray-600 max-w-2xl mb-6">{{ __('Book a car, van, or bus for your trip — with or without a tour package.') }}</p>

        <form method="GET" class="flex flex-wrap gap-3 mb-8">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search vehicles...') }}"
                   class="rounded-md border-gray-300 shadow-sm text-sm focus:border-primary focus:ring-primary">

            <select name="destination" onchange="this.form.submit()" class="rounded-md border-gray-300 shadow-sm text-sm focus:border-primary focus:ring-primary">
                <option value="">{{ __('All destinations') }}</option>
                @foreach ($destinations as $destination)
                    <option value="{{ $destination->slug }}" @selected(request('destination') === $destination->slug)>{{ $destination->name }}</option>
                @endforeach
            </select>

            <select name="vehicle_type" onchange="this.form.submit()" class="rounded-md border-gray-300 shadow-sm text-sm focus:border-primary focus:ring-primary">
                <option value="">{{ __('All vehicle types') }}</option>
                @foreach ($vehicleTypes as $vehicleType)
                    <option value="{{ $vehicleType->slug }}" @selected(request('vehicle_type') === $vehicleType->slug)>{{ $vehicleType->name }}</option>
                @endforeach
            </select>

            <button class="text-sm text-primary hover:underline">{{ __('Search') }}</button>
        </form>

        @if ($vehicles->isEmpty())
            <x-ui.empty-state title="No vehicles match your filters" description="Try clearing the search or filters." />
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($vehicles as $vehicle)
                    <x-website.vehicle-card :vehicle="$vehicle" />
                @endforeach
            </div>
            <div class="mt-8">{{ $vehicles->links() }}</div>
        @endif
    </div>
</x-website-layout>
