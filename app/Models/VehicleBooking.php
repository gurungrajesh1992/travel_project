<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VehicleBooking extends Model
{
    protected $fillable = [
        'booking_ref', 'vehicle_id', 'user_id',
        'guest_name', 'guest_email', 'guest_phone',
        'pickup_date', 'return_date', 'pickup_location', 'drop_location', 'num_passengers',
        'total_amount', 'special_requests',
        'booking_status', 'payment_status', 'cancellation_reason', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'pickup_date' => 'date',
            'return_date' => 'date',
            'cancelled_at' => 'datetime',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(VehicleBookingStatusLog::class)->latest();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(VehicleBookingPayment::class);
    }

    public function customerName(): string
    {
        return $this->user?->name ?? $this->guest_name ?? 'Guest';
    }
}
