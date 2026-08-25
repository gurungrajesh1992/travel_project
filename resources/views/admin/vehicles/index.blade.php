<x-admin-layout title="Vehicles">
    <x-slot name="header">Vehicles</x-slot>

    <x-ui.card>
        <x-slot name="actions">
            <x-ui.button as="a" href="{{ route('admin.vehicles.create') }}" size="sm">Add Vehicle</x-ui.button>
        </x-slot>

        <form method="GET" class="mb-4 flex flex-wrap gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search vehicles..."
                   class="w-full sm:w-64 rounded-md border-gray-300 shadow-sm text-sm focus:border-primary focus:ring-primary">

            <select name="vehicle_type" onchange="this.form.submit()" class="rounded-md border-gray-300 shadow-sm text-sm focus:border-primary focus:ring-primary">
                <option value="">All types</option>
                @foreach ($vehicleTypes as $vehicleType)
                    <option value="{{ $vehicleType->id }}" @selected((string) request('vehicle_type') === (string) $vehicleType->id)>{{ $vehicleType->name }}</option>
                @endforeach
            </select>

            <x-ui.button type="submit" variant="secondary" size="sm">Filter</x-ui.button>
        </form>

        @if ($vehicles->isEmpty())
            <x-ui.empty-state title="No vehicles yet" description="Click &quot;Add Vehicle&quot; to create the first one." />
        @else
            <x-ui.data-table :headers="['Vehicle', 'Type', 'Destination', 'Capacity', 'Price/Day', 'Bookings', 'Status', '']">
                @foreach ($vehicles as $vehicle)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                @if ($vehicle->thumbnail)
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($vehicle->thumbnail) }}" class="h-10 w-14 rounded object-cover">
                                @else
                                    <span class="h-10 w-14 rounded bg-gray-200"></span>
                                @endif
                                <span class="font-medium text-gray-900">{{ $vehicle->name }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-gray-500">{{ $vehicle->vehicleType?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-500">{{ $vehicle->destination?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-500">{{ $vehicle->capacity }}</td>
                        <td class="px-4 py-3 text-gray-500">${{ number_format($vehicle->price_per_day, 2) }}</td>
                        <td class="px-4 py-3 text-gray-500">{{ $vehicle->bookings_count }}</td>
                        <td class="px-4 py-3"><x-ui.badge :color="$vehicle->status ? 'green' : 'gray'">{{ $vehicle->status ? 'Active' : 'Inactive' }}</x-ui.badge></td>
                        <td class="px-4 py-3 text-right space-x-3">
                            @if ($vehicle->status)
                                <a href="{{ route('vehicles.show', $vehicle) }}" target="_blank" class="text-gray-500 hover:underline">View</a>
                            @endif
                            <a href="{{ route('admin.vehicles.edit', $vehicle) }}" class="text-primary hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.vehicles.destroy', $vehicle) }}" class="inline" onsubmit="return confirm('Delete this vehicle?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:underline">Delete</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </x-ui.data-table>

            <x-ui.pagination-links :paginator="$vehicles" />
        @endif
    </x-ui.card>
</x-admin-layout>
