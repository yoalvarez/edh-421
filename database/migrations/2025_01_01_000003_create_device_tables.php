<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel perangkat (final state):
 * - devices         : semua jenis perangkat IT (laptop, desktop, printer, router, dll.)
 * - device_attributes : definisi atribut dinamis yang dapat dikelola admin
 * - device_attribute_values : nilai atribut per perangkat
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();

            $table->enum('type', [
                'laptop', 'desktop', 'all-in-one', 'workstation',
                'printer', 'scanner', 'router', 'switch', 'access-point', 'other',
            ])->default('desktop');

            // Identitas jaringan
            $table->string('hostname')->nullable();
            $table->string('ip_address')->nullable();
            // Sistem operasi
            $table->string('os')->nullable();

            // Spesifikasi hardware
            $table->string('processor')->nullable();
            $table->string('ram')->nullable();
            $table->enum('storage_type', ['SSD', 'HDD', 'NVMe', 'Hybrid'])->nullable();

            // Kolom khusus printer/scanner
            $table->enum('printer_connection', ['USB', 'Network', 'Wireless', 'Bluetooth'])->nullable();
            $table->string('printer_function')->nullable();

            // Identitas fisik
            $table->string('brand')->nullable();
            $table->string('serial_number')->nullable()->unique();

            $table->enum('condition', ['excellent', 'good', 'fair', 'poor', 'broken'])->default('good');
            $table->enum('status', ['active', 'inactive', 'maintenance', 'retired'])->default('active');
            $table->text('notes')->nullable();

            // Lokasi fisik & penanggung jawab
            $table->string('responsible_section')->nullable();

            $table->timestamps();

            // Performance indexes
            $table->index('status');
            $table->index('condition');
            $table->index('type');
            $table->index('created_at');
            $table->index(['created_at', 'id'], 'devices_created_at_id_index');
        });

        // Atribut dinamis yang dapat dikonfigurasi admin
        Schema::create('device_attributes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->enum('type', ['text', 'number', 'select', 'boolean', 'date', 'textarea'])->default('text');
            $table->json('options')->nullable(); // untuk type select
            $table->boolean('is_required')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // Nilai atribut per perangkat
        Schema::create('device_attribute_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_attribute_id')->constrained()->cascadeOnDelete();
            $table->text('value')->nullable();
            $table->timestamps();

            $table->unique(['device_id', 'device_attribute_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_attribute_values');
        Schema::dropIfExists('device_attributes');
        Schema::dropIfExists('devices');
    }
};
