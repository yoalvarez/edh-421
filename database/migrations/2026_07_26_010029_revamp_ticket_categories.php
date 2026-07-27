<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Change category column from ENUM to VARCHAR and add sub_category
        Schema::table('tickets', function (Blueprint $table) {
            // Using raw statement to safely modify enum to varchar in MySQL
            DB::statement("ALTER TABLE tickets MODIFY category VARCHAR(255) NOT NULL DEFAULT 'general_support'");
            
            $table->string('sub_category')->nullable()->after('category');
        });

        // 2. Map old ITIL categories to new Root Cause categories
        $mapping = [
            'incident_management' => ['category' => 'hardware', 'sub_category' => 'Insiden Perangkat'],
            'asset_management' => ['category' => 'hardware', 'sub_category' => 'Aset'],
            'service_request' => ['category' => 'software', 'sub_category' => 'Permintaan Layanan'],
            'network_support' => ['category' => 'network', 'sub_category' => 'Infrastruktur'],
            'access_management' => ['category' => 'account_access', 'sub_category' => 'Manajemen Akses'],
            'security_support' => ['category' => 'account_access', 'sub_category' => 'Keamanan'],
            'user_support' => ['category' => 'general_support', 'sub_category' => 'Bantuan User'],
            'change_management' => ['category' => 'general_support', 'sub_category' => 'Manajemen Perubahan'],
            'documentation_kb' => ['category' => 'general_support', 'sub_category' => 'Dokumentasi'],
        ];

        foreach ($mapping as $old => $new) {
            DB::table('tickets')->where('category', $old)->update([
                'category' => $new['category'],
                'sub_category' => $new['sub_category'],
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn('sub_category');
            
            // Revert category back to original ENUM (this is a simplified down method, 
            // data might be lost/incompatible if mapped back naively)
            DB::statement("ALTER TABLE tickets MODIFY category ENUM('incident_management','service_request','user_support','access_management','asset_management','change_management','network_support','security_support','documentation_kb') NOT NULL DEFAULT 'incident_management'");
        });
    }
};
