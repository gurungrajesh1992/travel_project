<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Builds out the phase-2 vehicle stub into a real module: CRUD-able vehicle
// types/vehicles with images, and a booking flow that mirrors the tour
// booking flow (guest/registered, status logs, payment verification).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicle_types', function (Blueprint $table) {
            $table->string('slug', 100)->nullable()->unique()->after('name');
            $table->string('description', 255)->nullable()->after('slug');
            $table->integer('sort_order')->default(0)->after('description');
            $table->boolean('status')->default(true)->after('sort_order');
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->foreignId('destination_id')->nullable()->after('vehicle_type_id')->constrained('destinations')->nullOnDelete();
            $table->string('slug', 180)->nullable()->unique()->after('name');
            $table->string('short_description', 500)->nullable()->after('slug');
            $table->text('description')->nullable()->after('short_description');
            $table->string('thumbnail')->nullable()->after('description');
            $table->string('transmission', 20)->nullable()->after('capacity');
            $table->boolean('is_featured')->default(false)->after('price_per_day');
        });

        Schema::create('vehicle_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->string('file_path');
            $table->integer('sort_order')->default(0);
        });

        Schema::table('vehicle_bookings', function (Blueprint $table) {
            $table->string('booking_ref', 50)->nullable()->unique()->after('id');
            $table->string('guest_name', 150)->nullable()->after('user_id');
            $table->string('guest_email', 150)->nullable()->after('guest_name');
            $table->string('guest_phone', 30)->nullable()->after('guest_email');
            $table->string('pickup_location', 255)->nullable()->after('pickup_date');
            $table->string('drop_location', 255)->nullable()->after('return_date');
            $table->unsignedInteger('num_passengers')->default(1)->after('drop_location');
            $table->text('special_requests')->nullable()->after('total_amount');
            $table->renameColumn('status', 'booking_status');
            $table->enum('payment_status', ['unpaid', 'partial', 'paid', 'refunded'])->default('unpaid')->after('booking_status');
            $table->enum('booking_status', ['pending', 'confirmed', 'cancelled', 'completed'])->default('pending')->change();
            $table->text('cancellation_reason')->nullable()->after('payment_status');
            $table->timestamp('cancelled_at')->nullable()->after('cancellation_reason');
        });

        Schema::create('vehicle_booking_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_booking_id')->constrained('vehicle_bookings')->cascadeOnDelete();
            $table->string('from_status', 50)->nullable();
            $table->string('to_status', 50);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 255)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('vehicle_booking_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_booking_id')->constrained('vehicle_bookings')->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('payment_method', 50);
            $table->string('receipt_path')->nullable();
            $table->enum('status', ['pending', 'success', 'failed', 'refunded'])->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_booking_payments');
        Schema::dropIfExists('vehicle_booking_status_logs');

        Schema::table('vehicle_bookings', function (Blueprint $table) {
            $table->dropColumn([
                'booking_ref', 'guest_name', 'guest_email', 'guest_phone',
                'pickup_location', 'drop_location', 'num_passengers', 'special_requests',
                'payment_status', 'cancellation_reason', 'cancelled_at',
            ]);
            $table->renameColumn('booking_status', 'status');
        });

        Schema::dropIfExists('vehicle_images');

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('destination_id');
            $table->dropColumn(['slug', 'short_description', 'description', 'thumbnail', 'transmission', 'is_featured']);
        });

        Schema::table('vehicle_types', function (Blueprint $table) {
            $table->dropColumn(['slug', 'description', 'sort_order', 'status']);
        });
    }
};
