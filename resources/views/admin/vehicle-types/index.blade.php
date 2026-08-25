<x-admin-layout title="Vehicle Types">
    <x-slot name="header">Vehicle Types</x-slot>

    <x-ui.card>
        <x-slot name="actions">
            <x-ui.button as="a" href="{{ route('admin.vehicle-types.create') }}" size="sm">Add Vehicle Type</x-ui.button>
        </x-slot>

        <form method="GET" class="mb-4">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search vehicle types..."
                   class="w-full sm:w-64 rounded-md border-gray-300 shadow-sm text-sm focus:border-primary focus:ring-primary">
        </form>

        @if ($vehicleTypes->isEmpty())
            <x-ui.empty-state title="No vehicle types yet" description="Click &quot;Add Vehicle Type&quot; to create the first one." />
        @else
            <x-ui.data-table :headers="['Name', 'Vehicles', 'Status', '']">
                @foreach ($vehicleTypes as $vehicleType)
                    <tr>
                        <td class="px-4 py-3 font-medium text-gray-900">{{ $vehicleType->name }}</td>
                        <td class="px-4 py-3 text-gray-500">{{ $vehicleType->vehicles_count }}</td>
                        <td class="px-4 py-3"><x-ui.badge :color="$vehicleType->status ? 'green' : 'gray'">{{ $vehicleType->status ? 'Active' : 'Inactive' }}</x-ui.badge></td>
                        <td class="px-4 py-3 text-right space-x-3">
                            <a href="{{ route('admin.vehicle-types.edit', $vehicleType) }}" class="text-primary hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.vehicle-types.destroy', $vehicleType) }}" class="inline" onsubmit="return confirm('Delete this vehicle type?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:underline">Delete</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </x-ui.data-table>

            <x-ui.pagination-links :paginator="$vehicleTypes" />
        @endif
    </x-ui.card>
</x-admin-layout>
