<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVehicleRequest;
use App\Http\Requests\Admin\UpdateVehicleRequest;
use App\Models\Destination;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function index(Request $request): View
    {
        $vehicles = Vehicle::query()
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->string('search').'%'))
            ->when($request->filled('vehicle_type'), fn ($q) => $q->where('vehicle_type_id', $request->integer('vehicle_type')))
            ->with(['vehicleType', 'destination'])
            ->withCount('bookings')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.vehicles.index', [
            'vehicles' => $vehicles,
            'vehicleTypes' => VehicleType::orderBy('sort_order')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.vehicles.create', $this->formOptions());
    }

    public function store(StoreVehicleRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = ($data['slug'] ?? '') ?: Str::slug($data['name']);
        $data['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $request->file('thumbnail')->store('vehicles', 'public');
        }

        $vehicle = Vehicle::create($data);

        return redirect()->route('admin.vehicles.edit', $vehicle)->with('status', 'Vehicle created. Add gallery images below.');
    }

    public function edit(Vehicle $vehicle): View
    {
        $vehicle->load('images');

        return view('admin.vehicles.edit', ['vehicle' => $vehicle] + $this->formOptions());
    }

    public function update(UpdateVehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = ($data['slug'] ?? '') ?: Str::slug($data['name']);
        $data['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('thumbnail')) {
            if ($vehicle->thumbnail) {
                Storage::disk('public')->delete($vehicle->thumbnail);
            }
            $data['thumbnail'] = $request->file('thumbnail')->store('vehicles', 'public');
        }

        $vehicle->update($data);

        return redirect()->route('admin.vehicles.edit', $vehicle)->with('status', 'Vehicle updated.');
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        if ($vehicle->thumbnail) {
            Storage::disk('public')->delete($vehicle->thumbnail);
        }

        foreach ($vehicle->images as $image) {
            Storage::disk('public')->delete($image->file_path);
        }

        $vehicle->delete();

        return redirect()->route('admin.vehicles.index')->with('status', 'Vehicle deleted.');
    }

    public function storeImages(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $data = $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['image', 'max:4096'],
        ]);

        $nextOrder = $vehicle->images()->count();

        foreach ($data['files'] as $i => $file) {
            $vehicle->images()->create([
                'file_path' => $file->store('vehicles/gallery', 'public'),
                'sort_order' => $nextOrder + $i,
            ]);
        }

        return back()->with('status', count($data['files']).' photo(s) added.');
    }

    public function destroyImage(Vehicle $vehicle, \App\Models\VehicleImage $image): RedirectResponse
    {
        abort_unless($image->vehicle_id === $vehicle->id, 404);

        Storage::disk('public')->delete($image->file_path);
        $image->delete();

        return back()->with('status', 'Image removed.');
    }

    private function formOptions(): array
    {
        return [
            'vehicleTypes' => VehicleType::orderBy('sort_order')->get(),
            'destinations' => Destination::active()->orderBy('name')->get(),
        ];
    }
}
