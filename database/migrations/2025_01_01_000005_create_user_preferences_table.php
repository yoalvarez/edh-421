<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Preferensi UI per user (dipisah dari tabel users).
 * Relasi 1:1 dengan users, di-load on-demand.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();

            // Warna & tema
            $table->string('theme')->default('default');
            $table->string('theme_color')->nullable()->default('amber');
            $table->string('theme_gray')->default('slate');
            $table->tinyInteger('theme_gray_level')->unsigned()->default(1);

            // Tata letak UI
            $table->string('theme_sidebar_style')->default('default');
            $table->string('theme_navbar_style')->default('clean');
            $table->string('theme_density')->default('comfortable');
            $table->string('theme_radius')->default('default');
            $table->string('theme_content_width')->default('normal');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_preferences');
    }
};
