<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * DatabaseSeeder utama DJMU Finance.
 *
 * Urutan seeder WAJIB diperhatikan karena ada dependensi FK:
 * 1. RolePermissionSeeder — roles & permissions (tidak bergantung model lain)
 * 2. CabangSeeder         — master cabang
 * 3. CoaSeeder            — bagan akun (self-referential parent_id)
 *
 * Semua seeder bersifat idempoten (updateOrCreate/firstOrCreate).
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Seed database aplikasi DJMU Finance.
     */
    public function run(): void
    {
        $this->call([
            // 1. RBAC: roles & permissions granular
            RolePermissionSeeder::class,

            // 2. Master cabang klinik HD
            CabangSeeder::class,

            // 3. Bagan Akun (COA) — 7 kategori, 60+ akun
            CoaSeeder::class,
        ]);

        // Buat user admin default jika belum ada
        // Idempoten: firstOrCreate agar tidak duplikat
        $admin = User::firstOrCreate(
            ['email' => 'admin@djmu.co.id'],
            [
                'name'              => 'Super Admin DJMU',
                'email_verified_at' => now(),
                'password'          => \Illuminate\Support\Facades\Hash::make('admin123!'),
            ]
        );

        // Assign role super_admin ke user admin default
        if (! $admin->hasRole('super_admin')) {
            $admin->assignRole('super_admin');
        }

        $this->command->info('Admin default: admin@djmu.co.id / admin123!');
        $this->command->warn('⚠️  GANTI PASSWORD ADMIN sebelum ke produksi!');
    }
}
