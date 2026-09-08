<x-website-layout :title="$vehicle->name">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">
            <div class="lg:col-span-2">
                <div class="h-80 rounded-lg overflow-hidden bg-gray-100" x-data="{ slide: 0 }">
                    @php $images = collect([$vehicle->thumbnail])->filter()->merge($vehicle->images->pluck('file_path'))->values(); @endphp
                    @if ($images->isNotEmpty())
                        @foreach ($images as $path)
                            <img x-show="slide === {{ $loop->index }}" x-cloak
                                 src="{{ \Illuminate\Support\Facades\Storage::url($path) }}" class="h-full w-full object-cover">
                        @endforeach
                        @if ($images->count() > 1)
                            <div class="relative -mt-10 flex justify-center gap-2 pb-2">
                                @foreach ($images as $path)
                                    <button type="button" @click="slide = {{ $loop->index }}"
                                            :class="slide === {{ $loop->index }} ? 'bg-primary' : 'bg-white/70'"
                                            class="h-2 w-2 rounded-full"></button>
                                @endforeach
                            </div>
                        @endif
                    @else
                        <div class="h-full w-full flex items-center justify-center text-gray-400">{{ __('No image') }}</div>
                    @endif
                </div>

                <p class="mt-6 text-xs font-medium text-primary uppercase tracking-wide">
                    {{ $vehicle->vehicleType?->name ?? __('Vehicle') }} @if ($vehicle->destination) &middot; {{ $vehicle->destination->name }} @endif
                </p>
                <h1 class="mt-1 text-2xl font-bold text-gray-900">{{ $vehicle->name }}</h1>

                <div class="mt-4 flex flex-wrap gap-4 text-sm text-gray-600">
                    <span>{{ $vehicle->capacity }} {{ __('seats') }}</span>
                    @if ($vehicle->transmission)
                        <span>&middot; {{ $vehicle->transmission }}</span>
                    @endif
                </div>

                @if ($vehicle->short_description)
                    <p class="mt-4 text-gray-600">{{ $vehicle->short_description }}</p>
                @endif

                @if ($vehicle->description)
                    <div class="mt-6 prose prose-sm max-w-none text-gray-700">{!! nl2br(e($vehicle->description)) !!}</div>
                @endif
            </div>

            <div>
                <div class="sticky top-24 bg-white rounded-lg border border-gray-200 shadow-sm p-5">
                    <p class="text-2xl font-bold text-gray-900">${{ number_format($vehicle->price_per_day, 2) }} <span class="text-sm font-normal text-gray-500">/ {{ __('day') }}</span></p>

                    @if (session('status'))
                        <x-ui.alert type="success" class="mt-4">{{ session('status') }}</x-ui.alert>
                    @endif

                    <form method="POST" action="{{ route('vehicles.book', $vehicle) }}" class="mt-4 space-y-4">
                        @csrf
                        <div class="grid grid-cols-2 gap-3">
                            <x-ui.input label="Pickup Date" name="pickup_date" type="date" required />
                            <x-ui.input label="Return Date" name="return_date" type="date" required />
                        </div>
                        <x-ui.input label="Pickup Location" name="pickup_location" />
                        <x-ui.input label="Drop Location" name="drop_location" />
                        <x-ui.input label="Passengers" name="num_passengers" type="number" min="1" max="{{ $vehicle->capacity }}" value="1" required />

                        @guest
                            <x-ui.input label="Full Name" name="guest_name" required />
                            <x-ui.input label="Email" name="guest_email" type="email" required />
                        @endguest
                        <x-ui.input label="Phone" name="guest_phone" />

                        <x-ui.textarea label="Special Requests" name="special_requests" rows="2" />

                        <x-ui.button type="submit" class="w-full justify-center">Book This Vehicle</x-ui.button>
                    </form>
                </div>
            </div>
        </div>

        @if ($relatedVehicles->isNotEmpty())
            <div class="mt-16">
                <h2 class="text-xl font-semibold text-gray-900 mb-6">{{ __('Similar Vehicles') }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                    @foreach ($relatedVehicles as $related)
                        <x-website.vehicle-card :vehicle="$related" />
                    @endforeach
                </div>
            </div>
        @endif

        <div class="mt-10">
            <a href="{{ route('vehicles.index') }}" class="text-sm text-primary hover:underline">&larr; {{ __('Back to all vehicles') }}</a>
        </div>
    </div>
</x-website-layout>
