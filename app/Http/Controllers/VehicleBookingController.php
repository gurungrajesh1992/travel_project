<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\VehicleBooking;
use App\Services\Notifications\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VehicleBookingController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function store(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $data = $request->validate([
            'pickup_date' => ['required', 'date', 'after_or_equal:today'],
            'return_date' => ['required', 'date', 'after_or_equal:pickup_date'],
            'pickup_location' => ['nullable', 'string', 'max:255'],
            'drop_location' => ['nullable', 'string', 'max:255'],
            'num_passengers' => ['required', 'integer', 'min:1', 'max:'.$vehicle->capacity],
            'special_requests' => ['nullable', 'string', 'max:1000'],
            'guest_name' => [Rule::requiredIf(! $request->user()), 'nullable', 'string', 'max:150'],
            'guest_email' => [Rule::requiredIf(! $request->user()), 'nullable', 'email', 'max:150'],
            'guest_phone' => ['nullable', 'string', 'max:30'],
        ]);

        $days = max(1, \Illuminate\Support\Carbon::parse($data['pickup_date'])->diffInDays(\Illuminate\Support\Carbon::parse($data['return_date'])) + 1);
        $totalAmount = $days * (float) $vehicle->price_per_day;

        $booking = DB::transaction(function () use ($request, $vehicle, $data, $totalAmount) {
            $booking = VehicleBooking::create([
                'booking_ref' => 'VH-'.strtoupper(Str::random(8)),
                'vehicle_id' => $vehicle->id,
                'user_id' => $request->user()?->id,
                'guest_name' => $request->user() ? null : ($data['guest_name'] ?? null),
                'guest_email' => $request->user() ? null : ($data['guest_email'] ?? null),
                'guest_phone' => $data['guest_phone'] ?? null,
                'pickup_date' => $data['pickup_date'],
                'return_date' => $data['return_date'],
                'pickup_location' => $data['pickup_location'] ?? null,
                'drop_location' => $data['drop_location'] ?? null,
                'num_passengers' => $data['num_passengers'],
                'total_amount' => $totalAmount,
                'special_requests' => $data['special_requests'] ?? null,
                'booking_status' => 'pending',
                'payment_status' => 'unpaid',
            ]);

            $booking->statusLogs()->create([
                'to_status' => 'pending',
                'changed_by' => $request->user()?->id,
                'note' => 'Booking submitted from website.',
                'created_at' => now(),
            ]);

            return $booking;
        });

        $this->notifications->notify(
            NotificationService::NEW_BOOKING,
            'New vehicle booking '.$booking->booking_ref,
            sprintf('%s booked %s, %s to %s.', $booking->user?->name ?? $booking->guest_name ?? 'Guest', $vehicle->name, $data['pickup_date'], $data['return_date']),
            route('admin.vehicle-bookings.show', $booking),
            $booking,
        );

        return redirect()->route('vehicle-bookings.confirmation', $booking)
            ->with('status', 'Vehicle booking submitted! Reference: '.$booking->booking_ref);
    }

    public function confirmation(VehicleBooking $vehicleBooking): View
    {
        $vehicleBooking->load(['vehicle', 'payments']);

        return view('website.vehicle-bookings.confirmation', ['booking' => $vehicleBooking]);
    }

    public function uploadPayment(Request $request, VehicleBooking $vehicleBooking): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', 'max:50'],
            'receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $vehicleBooking->payments()->create([
            'amount' => $data['amount'],
            'payment_method' => $data['payment_method'],
            'receipt_path' => $request->file('receipt')->store('vehicle-payment-receipts', 'public'),
            'status' => 'pending',
            'created_at' => now(),
        ]);

        if ($vehicleBooking->payment_status === 'unpaid') {
            $vehicleBooking->update(['payment_status' => 'partial']);
        }

        $this->notifications->notify(
            NotificationService::PAYMENT,
            'Payment receipt for '.$vehicleBooking->booking_ref,
            sprintf('A %s receipt of %s was uploaded. Needs verification.', $data['payment_method'], number_format((float) $data['amount'], 2)),
            route('admin.vehicle-bookings.show', $vehicleBooking),
            $vehicleBooking,
        );

        return back()->with('status', 'Payment receipt uploaded. Our team will verify it shortly.');
    }
}
