<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\VehicleBooking;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleBookingController extends Controller
{
    public function index(Request $request): View
    {
        $bookings = $request->user()->vehicleBookings()
            ->with('vehicle')
            ->latest()
            ->paginate(10);

        return view('customer.vehicle-bookings.index', compact('bookings'));
    }

    public function show(Request $request, VehicleBooking $vehicleBooking): View
    {
        abort_unless($vehicleBooking->user_id === $request->user()->id, 403);

        $vehicleBooking->load(['vehicle', 'payments', 'statusLogs']);

        return view('customer.vehicle-bookings.show', ['booking' => $vehicleBooking]);
    }
}
