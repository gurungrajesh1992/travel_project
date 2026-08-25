<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function index(Request $request): View
    {
        $vehicles = Vehicle::active()
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->string('search').'%'))
            ->when($request->filled('vehicle_type'), fn ($q) => $q->whereHas(
                'vehicleType',
                fn ($t) => $t->where('vehicle_types.slug', $request->string('vehicle_type'))
            ))
            ->when($request->filled('destination'), fn ($q) => $q->whereHas(
                'destination',
                fn ($d) => $d->where('destinations.slug', $request->string('destination'))
            ))
            ->with(['vehicleType', 'destination'])
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('website.vehicles.index', [
            'vehicles' => $vehicles,
            'vehicleTypes' => VehicleType::active()->orderBy('sort_order')->get(),
            'destinations' => Destination::active()->topLevel()->orderBy('name')->get(),
        ]);
    }

    public function show(Vehicle $vehicle): View
    {
        abort_unless($vehicle->status, 404);

        $vehicle->load(['vehicleType', 'destination', 'images']);

        $relatedVehicles = Vehicle::active()
            ->where('id', '!=', $vehicle->id)
            ->where('vehicle_type_id', $vehicle->vehicle_type_id)
            ->take(3)
            ->get();

        return view('website.vehicles.show', compact('vehicle', 'relatedVehicles'));
    }
}
