<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleBookingPayment extends Model
{
    public $timestamps = false;

    protected $fillable = ['vehicle_booking_id', 'amount', 'payment_method', 'receipt_path', 'status', 'paid_at', 'created_at'];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function vehicleBooking(): BelongsTo
    {
        return $this->belongsTo(VehicleBooking::class);
    }
}
