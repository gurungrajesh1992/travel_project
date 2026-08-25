<x-admin-layout title="Edit Vehicle">
    <x-slot name="header">Edit Vehicle</x-slot>

    <div class="space-y-6">
        <form method="POST" action="{{ route('admin.vehicles.update', $vehicle) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('admin.vehicles.form')
        </form>

        <x-ui.card title="Gallery" collapsible collapsed>
            <div class="flex flex-wrap gap-3 mb-4">
                @forelse ($vehicle->images as $image)
                    <div class="relative">
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($image->file_path) }}" class="h-20 w-20 object-cover rounded">
                        <form method="POST" action="{{ route('admin.vehicles.images.destroy', [$vehicle, $image]) }}" class="absolute -top-2 -right-2">
                            @csrf @method('DELETE')
                            <button class="bg-red-600 text-white rounded-full h-5 w-5 text-xs">&times;</button>
                        </form>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No gallery photos yet.</p>
                @endforelse
            </div>
            <form method="POST" action="{{ route('admin.vehicles.images.store', $vehicle) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                @csrf
                <input type="file" name="files[]" accept="image/*" multiple class="text-sm">
                <x-ui.button size="sm" variant="secondary">Add Photo(s)</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-admin-layout>
