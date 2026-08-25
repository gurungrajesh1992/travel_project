<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVehicleTypeRequest;
use App\Http\Requests\Admin\UpdateVehicleTypeRequest;
use App\Models\VehicleType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class VehicleTypeController extends Controller
{
    public function index(Request $request): View
    {
        $vehicleTypes = VehicleType::query()
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->string('search').'%'))
            ->withCount('vehicles')
            ->orderBy('sort_order')
            ->paginate(15)
            ->withQueryString();

        return view('admin.vehicle-types.index', ['vehicleTypes' => $vehicleTypes]);
    }

    public function create(): View
    {
        return view('admin.vehicle-types.create');
    }

    public function store(StoreVehicleTypeRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = ($data['slug'] ?? '') ?: Str::slug($data['name']);

        VehicleType::create($data);

        return redirect()->route('admin.vehicle-types.index')->with('status', 'Vehicle type created.');
    }

    public function edit(VehicleType $vehicleType): View
    {
        return view('admin.vehicle-types.edit', ['vehicleType' => $vehicleType]);
    }

    public function update(UpdateVehicleTypeRequest $request, VehicleType $vehicleType): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = ($data['slug'] ?? '') ?: Str::slug($data['name']);

        $vehicleType->update($data);

        return redirect()->route('admin.vehicle-types.index')->with('status', 'Vehicle type updated.');
    }

    public function destroy(VehicleType $vehicleType): RedirectResponse
    {
        $vehicleType->delete();

        return redirect()->route('admin.vehicle-types.index')->with('status', 'Vehicle type deleted.');
    }
}
