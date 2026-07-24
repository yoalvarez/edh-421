<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel kendaraan dinas:
 * - vehicles       : daftar kendaraan beserta kondisi dan spesifikasinya
 * - vehicle_bookings : peminjaman kendaraan dinas (termasuk data pengembalian)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('plate_number')->unique();
            $table->string('brand');
            $table->string('model');
            $table->year('year')->nullable();
            $table->string('color')->nullable();
            $table->unsignedTinyInteger('capacity')->default(4);
            $table->enum('fuel_type', ['bensin', 'solar', 'listrik'])->default('bensin');
            $table->enum('ownership', ['dinas', 'sewa'])->default('dinas');
            $table->enum('condition', ['excellent', 'good', 'fair', 'poor'])->default('good');
            $table->enum('status', ['available', 'in_use', 'maintenance', 'retired'])->default('available');
            $table->date('last_service_date')->nullable();
            $table->date('tax_expiry_date')->nullable();
            $table->date('inspection_expiry_date')->nullable();
            $table->string('image')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('vehicle_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_number')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();

            // Data pengemudi
            $table->string('driver_name');
            $table->string('driver_phone')->nullable();

            // Data surat tugas
            $table->string('document_number');
            $table->json('passengers')->nullable();

            // Data perjalanan
            $table->string('destination');
            $table->text('purpose');
            $table->date('start_date');
            $table->date('end_date');
            $table->time('departure_time')->nullable();

            $table->enum('status', ['approved', 'in_use', 'completed', 'cancelled'])->default('approved');

            // Data pengembalian
            $table->unsignedInteger('start_odometer')->nullable();
            $table->unsignedInteger('end_odometer')->nullable();
            $table->enum('fuel_level', ['empty', 'quarter', 'half', 'three_quarter', 'full'])->nullable();
            $table->text('return_condition')->nullable();
            $table->text('return_notes')->nullable();
            $table->timestamp('returned_at')->nullable();

            $table->text('notes')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();

            // Performance indexes
            $table->index(['vehicle_id', 'start_date', 'end_date', 'status']);
            $table->index('status');
            $table->index(['start_date', 'end_date'], 'vehicle_bookings_dates_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_bookings');
        Schema::dropIfExists('vehicles');
    }
};
