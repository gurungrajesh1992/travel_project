<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The phase-2 stub only ever defined `created_at` on vehicle_bookings (no
// `updated_at`), but VehicleBooking uses Eloquent's default timestamps
// (like Booking) since admin status/payment updates need an updated_at.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicle_bookings', function (Blueprint $table) {
            $table->timestamp('updated_at')->nullable()->after('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('vehicle_bookings', function (Blueprint $table) {
            $table->dropColumn('updated_at');
        });
    }
};
