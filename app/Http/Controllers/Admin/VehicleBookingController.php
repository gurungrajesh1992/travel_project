<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VehicleBooking;
use App\Models\VehicleBookingPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleBookingController extends Controller
{
    public function index(Request $request): View
    {
        $bookings = VehicleBooking::query()
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->string('search');
                $q->where(function ($q) use ($search) {
                    $q->where('booking_ref', 'like', "%{$search}%")
                        ->orWhere('guest_name', 'like', "%{$search}%")
                        ->orWhere('guest_email', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                        ->orWhereHas('vehicle', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('booking_status'), fn ($q) => $q->where('booking_status', $request->string('booking_status')))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->string('payment_status')))
            ->with(['vehicle', 'user'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.vehicle-bookings.index', ['bookings' => $bookings]);
    }

    public function show(VehicleBooking $vehicleBooking): View
    {
        $vehicleBooking->load(['vehicle', 'user', 'payments', 'statusLogs.changedBy']);

        return view('admin.vehicle-bookings.show', ['booking' => $vehicleBooking]);
    }

    public function updateStatus(Request $request, VehicleBooking $vehicleBooking): RedirectResponse
    {
        $data = $request->validate([
            'booking_status' => ['required', 'in:pending,confirmed,cancelled,completed'],
            'note' => ['nullable', 'string', 'max:255'],
            'cancellation_reason' => ['required_if:booking_status,cancelled', 'nullable', 'string', 'max:500'],
        ]);

        $fromStatus = $vehicleBooking->booking_status;
        $toStatus = $data['booking_status'];

        if ($fromStatus === $toStatus) {
            return back()->with('status', 'Booking is already '.$toStatus.'.');
        }

        $vehicleBooking->update([
            'booking_status' => $toStatus,
            'cancellation_reason' => $toStatus === 'cancelled' ? $data['cancellation_reason'] : null,
            'cancelled_at' => $toStatus === 'cancelled' ? now() : null,
        ]);

        $vehicleBooking->statusLogs()->create([
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'changed_by' => $request->user()->id,
            'note' => $data['note'] ?? $data['cancellation_reason'] ?? null,
            'created_at' => now(),
        ]);

        return back()->with('status', 'Booking marked as '.$toStatus.'.');
    }

    public function updatePayment(Request $request, VehicleBookingPayment $payment): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:pending,success,failed,refunded']]);

        $payment->update([
            'status' => $data['status'],
            'paid_at' => $data['status'] === 'success' ? ($payment->paid_at ?? now()) : $payment->paid_at,
        ]);

        $this->recomputePaymentStatus($payment->vehicleBooking);

        return back()->with('status', 'Payment updated.');
    }

    private function recomputePaymentStatus(VehicleBooking $booking): void
    {
        $paid = $booking->payments()->where('status', 'success')->sum('amount');

        $status = match (true) {
            $paid <= 0 && $booking->payments()->where('status', 'refunded')->exists() => 'refunded',
            $paid >= (float) $booking->total_amount && $booking->total_amount > 0 => 'paid',
            $paid > 0 => 'partial',
            default => 'unpaid',
        };

        $booking->update(['payment_status' => $status]);
    }
}
