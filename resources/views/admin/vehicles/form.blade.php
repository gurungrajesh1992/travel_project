<div class="space-y-6">
    <x-ui.card title="Basic Information" collapsible>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <x-ui.input label="Name" name="name" :value="$vehicle->name ?? ''" required class="sm:col-span-2" />
            <x-ui.input label="Slug (optional)" name="slug" :value="$vehicle->slug ?? ''" hint="Leave blank to auto-generate." class="sm:col-span-2" />
            <x-ui.input label="Short Description" name="short_description" translatable :value="$vehicle?->getTranslations('short_description') ?? []" class="sm:col-span-2" />
            <x-ui.textarea label="Description" name="description" translatable :value="$vehicle?->getTranslations('description') ?? []" rows="5" class="sm:col-span-2" />
        </div>
    </x-ui.card>

    <x-ui.card title="Specs & Location" collapsible>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
            <x-ui.select label="Vehicle Type" name="vehicle_type_id" :options="$vehicleTypes->pluck('name', 'id')" :selected="$vehicle->vehicle_type_id ?? null" placeholder="Select type" />
            <x-ui.select label="Destination" name="destination_id" :options="$destinations->pluck('name', 'id')" :selected="$vehicle->destination_id ?? null" placeholder="Any destination" />
            <x-ui.input label="Transmission" name="transmission" :value="$vehicle->transmission ?? ''" placeholder="Manual, Automatic" />
            <x-ui.input label="Capacity (seats)" name="capacity" type="number" min="1" :value="$vehicle->capacity ?? 4" required />
            <x-ui.input label="Price Per Day" name="price_per_day" type="number" step="0.01" :value="$vehicle->price_per_day ?? ''" required />
        </div>
    </x-ui.card>

    <x-ui.card title="Thumbnail & Status" collapsible>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div>
                <x-input-label for="thumbnail" value="Thumbnail" />
                <input type="file" name="thumbnail" id="thumbnail" accept="image/*" class="mt-1 block w-full text-sm">
                @if (!empty($vehicle?->thumbnail))
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($vehicle->thumbnail) }}" class="mt-2 h-20 rounded object-cover">
                @endif
                <x-input-error :messages="$errors->get('thumbnail')" class="mt-1" />
            </div>
            <div class="flex items-end gap-6 pb-2">
                <div>
                    <input type="hidden" name="is_featured" value="0">
                    <x-ui.checkbox label="Featured vehicle" name="is_featured" :checked="$vehicle->is_featured ?? false" />
                </div>
                <div>
                    <input type="hidden" name="status" value="0">
                    <x-ui.checkbox label="Active" name="status" :checked="$vehicle->status ?? true" />
                </div>
            </div>
        </div>
    </x-ui.card>

    <div class="flex gap-3">
        <x-ui.button type="submit">Save Vehicle</x-ui.button>
        <x-ui.button as="a" href="{{ route('admin.vehicles.index') }}" variant="secondary">Cancel</x-ui.button>
    </div>
</div>
