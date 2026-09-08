@props(['vehicle'])

<div class="flex flex-col bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden hover:shadow-md transition">
    <a href="{{ route('vehicles.show', $vehicle) }}" class="block">
        <div class="group relative h-44 bg-gray-100 overflow-hidden">
            @if ($vehicle->thumbnail)
                <img src="{{ \Illuminate\Support\Facades\Storage::url($vehicle->thumbnail) }}" class="h-full w-full object-cover">
            @else
                <div class="h-full w-full flex items-center justify-center text-gray-400 text-sm">{{ __('No image') }}</div>
            @endif

            <div class="absolute inset-0 bg-black/0 group-hover:bg-black/30 transition-colors duration-300"></div>

            <span class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2
                         inline-flex items-center justify-center rounded-full bg-primary text-primary-content
                         px-6 py-2 text-sm font-semibold shadow-sm
                         opacity-0 scale-75 group-hover:opacity-100 group-hover:scale-100 max-sm:opacity-100 max-sm:scale-100
                         transition-all duration-300">
                {{ __('Book Now') }}
            </span>
        </div>
        <div class="p-4">
            <p class="text-xs font-medium text-primary uppercase tracking-wide">
                {{ $vehicle->vehicleType?->name ?? __('Vehicle') }} @if ($vehicle->destination) &middot; {{ $vehicle->destination->name }} @endif
            </p>
            <p class="mt-1 font-semibold text-gray-900">{{ $vehicle->name }}</p>
            <p class="mt-1 text-sm text-gray-500">{{ $vehicle->capacity }} {{ __('seats') }} @if ($vehicle->transmission) &middot; {{ $vehicle->transmission }} @endif</p>
            <p class="mt-2 font-semibold text-gray-900">${{ number_format($vehicle->price_per_day, 0) }} <span class="text-xs font-normal text-gray-500">/ {{ __('day') }}</span></p>
        </div>
    </a>
</div>
