<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class BlackboxTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Pastikan role Member dan Admin ada
        Role::firstOrCreate(['name' => 'Member']);
        Role::firstOrCreate(['name' => 'Admin']);

        // Akun Pegawai (TF-01, TF-02)
        $pegawai = User::firstOrCreate(
            ['nip' => '199803124'],
            [
                'name' => 'Pegawai Penguji',
                'email' => 'pegawai.uji@example.com',
                'password' => Hash::make('PajakCimahi2026!'),
                'email_verified_at' => now(),
            ]
        );
        
        if (!$pegawai->hasRole('Member')) {
            $pegawai->assignRole('Member');
        }

        // Akun Adsis / Admin
        $adsis = User::firstOrCreate(
            ['email' => 'adsis@admin.com'],
            [
                'name' => 'Admin Sistem',
                'nip' => '111111111',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        if (!$adsis->hasRole('Admin')) {
            $adsis->assignRole('Admin');
        }
    }
}
