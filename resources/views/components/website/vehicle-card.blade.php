@props(['vehicle'])

<a href="{{ route('vehicles.show', $vehicle) }}" class="block bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden hover:shadow-md transition">
    <div class="h-44 bg-gray-100">
        @if ($vehicle->thumbnail)
            <img src="{{ \Illuminate\Support\Facades\Storage::url($vehicle->thumbnail) }}" class="h-full w-full object-cover">
        @else
            <div class="h-full w-full flex items-center justify-center text-gray-400 text-sm">No image</div>
        @endif
    </div>
    <div class="p-4">
        <p class="text-xs font-medium text-primary uppercase tracking-wide">
            {{ $vehicle->vehicleType?->name ?? 'Vehicle' }} @if ($vehicle->destination) &middot; {{ $vehicle->destination->name }} @endif
        </p>
        <p class="mt-1 font-semibold text-gray-900">{{ $vehicle->name }}</p>
        <p class="mt-1 text-sm text-gray-500">{{ $vehicle->capacity }} seats @if ($vehicle->transmission) &middot; {{ $vehicle->transmission }} @endif</p>
        <p class="mt-2 font-semibold text-gray-900">${{ number_format($vehicle->price_per_day, 0) }} <span class="text-xs font-normal text-gray-500">/ day</span></p>
    </div>
</a>
