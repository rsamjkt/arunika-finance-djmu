<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Seeder RBAC: Roles & Permissions aplikasi DJMU Finance.
 *
 * Seeder ini idempoten — aman dijalankan berulang kali tanpa duplikasi.
 * Format permission: modul.aksi (contoh: coa.view, jurnal.post, kasir.void).
 *
 * Referensi: docs/10_RBAC_MATRIX.md
 */
class RolePermissionSeeder extends Seeder
{
    /**
     * Daftar semua permission granular per modul.
     * Format: modul.aksi sesuai RBAC Matrix.
     */
    private array $permissions = [
        // Master data (cabang, barang, vendor, tarif, akun bank)
        'master.view',
        'master.manage',

        // Bagan Akun (COA)
        'coa.view',
        'coa.manage',

        // Jurnal Umum & Penyesuaian
        'jurnal.view',
        'jurnal.create',
        'jurnal.void',

        // Kasir Harian
        'kasir.view',
        'kasir.create',
        'kasir.edit',
        'kasir.void',

        // Piutang
        'piutang.view',
        'piutang.bayar',

        // Persediaan (stok, mutasi, transfer, opname)
        'persediaan.view',
        'persediaan.terima',
        'persediaan.transfer',
        'persediaan.terima_transfer',
        'persediaan.opname',

        // Pembelian & PO
        'pembelian.view',
        'pembelian.create',
        'pembelian.approve',

        // Hutang Usaha
        'hutang.view',
        'hutang.bayar',

        // Aset Tetap
        'aset.view',
        'aset.manage',
        'aset.penyusutan',

        // Pajak (PPN, PPh)
        'pajak.view',
        'pajak.proses',

        // Laporan Keuangan & Operasional
        'laporan.keuangan',
        'laporan.operasional',
        'laporan.export',

        // Integrasi Khanza
        'khanza.view',
        'khanza.sync',
        'khanza.rekonsiliasi',

        // Import data (cabang non-Khanza + konsolidasi)
        'import.view',
        'import.upload',
        'import.posting',

        // Periode Akuntansi & Closing
        'closing.view',
        'closing.proses',

        // Administrasi Sistem
        'sistem.user',
        'sistem.role',
        'sistem.setting',
        'sistem.audit',
        'sistem.backup',
    ];

    /**
     * Peta role → daftar permissions yang dimiliki.
     * Sesuai matriks di docs/10_RBAC_MATRIX.md.
     */
    private array $rolePermissions = [
        // Super Admin: semua permission
        'super_admin' => '*',

        // Direktur: approval + view, tanpa input harian
        'direktur' => [
            'master.view',
            'coa.view',
            'jurnal.view',
            'kasir.view',
            'piutang.view',
            'persediaan.view',
            'pembelian.view',
            'pembelian.approve',
            'hutang.view',
            'aset.view',
            'pajak.view',
            'laporan.keuangan',
            'laporan.operasional',
            'laporan.export',
            'khanza.view',
            'import.view',
            'closing.view',
            'closing.proses',
            'sistem.audit',
        ],

        // Akuntan: pengelola akuntansi penuh, tanpa kasir harian
        'akuntan' => [
            'master.view',
            'master.manage',
            'coa.view',
            'coa.manage',
            'jurnal.view',
            'jurnal.create',
            'jurnal.void',
            'kasir.view',
            'kasir.void',
            'piutang.view',
            'piutang.bayar',
            'persediaan.view',
            'pembelian.view',
            'hutang.view',
            'hutang.bayar',
            'aset.view',
            'aset.manage',
            'aset.penyusutan',
            'pajak.view',
            'pajak.proses',
            'laporan.keuangan',
            'laporan.operasional',
            'laporan.export',
            'khanza.view',
            'khanza.sync',
            'khanza.rekonsiliasi',
            'import.view',
            'import.upload',
            'import.posting',
            'closing.view',
            'closing.proses',
            'sistem.audit',
            'sistem.backup',
        ],

        // Kasir: operasional kasir harian, terikat cabang sendiri
        'kasir' => [
            'master.view',
            'kasir.view',
            'kasir.create',
            'kasir.edit',
            'kasir.void',  // hanya void milik sendiri & periode berjalan
            'piutang.view',
            'piutang.bayar',
            'persediaan.view',
            'laporan.operasional',
            'laporan.export',
        ],

        // Gudang: manajemen persediaan & penerimaan barang
        'gudang' => [
            'master.view',
            'persediaan.view',
            'persediaan.terima',
            'persediaan.transfer',
            'persediaan.terima_transfer',
            'persediaan.opname',
            'pembelian.view',
            'khanza.view',
            'import.view',
            'import.upload',
            'laporan.operasional',
            'laporan.export',
        ],

        // Pembelian: buat & kelola PO, tidak approve
        'pembelian' => [
            'master.view',
            'persediaan.view',
            'pembelian.view',
            'pembelian.create',
            'hutang.view',
            'import.view',
            'import.upload',
            'laporan.operasional',
            'laporan.export',
        ],

        // Auditor: view-only menyeluruh + audit trail + rekonsiliasi
        'auditor' => [
            'master.view',
            'coa.view',
            'jurnal.view',
            'kasir.view',
            'piutang.view',
            'persediaan.view',
            'pembelian.view',
            'hutang.view',
            'aset.view',
            'pajak.view',
            'laporan.keuangan',
            'laporan.operasional',
            'laporan.export',
            'khanza.view',
            'khanza.rekonsiliasi',
            'import.view',
            'closing.view',
            'sistem.audit',
        ],
    ];

    /**
     * Jalankan seeder.
     */
    public function run(): void
    {
        // Reset cache permission Spatie
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $this->command->info('Membuat permissions...');

        // Buat semua permission secara idempoten
        foreach ($this->permissions as $permName) {
            Permission::firstOrCreate(
                ['name' => $permName, 'guard_name' => 'web']
            );
        }

        $this->command->info('Membuat roles & assign permissions...');

        // Buat setiap role dan assign permissions
        foreach ($this->rolePermissions as $roleName => $perms) {
            $role = Role::firstOrCreate(
                ['name' => $roleName, 'guard_name' => 'web']
            );

            if ($perms === '*') {
                // super_admin mendapat semua permission
                $role->syncPermissions(Permission::all());
            } else {
                // Role lain mendapat daftar permission spesifik
                $role->syncPermissions($perms);
            }

            $count = is_array($perms) ? count($perms) : Permission::count();
            $this->command->line("  ✓ Role [{$roleName}] → {$count} permissions");
        }

        $this->command->info('RBAC selesai: ' . count($this->permissions) . ' permissions, ' . count($this->rolePermissions) . ' roles.');
    }
}
