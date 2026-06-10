<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: arunika_stok_opname + arunika_stok_opname_detail
 *
 * Opname stok = inventarisasi fisik untuk rekonsiliasi antara
 * stok sistem dan kondisi fisik sebenarnya di gudang/cabang.
 *
 * Kolom `selisih` di tabel detail adalah GENERATED COLUMN (MariaDB):
 * selisih = qty_fisik - qty_sistem
 * Dibuat via raw DB::statement() karena Blueprint tidak mendukung generated column penuh.
 *
 * Jurnal penyesuaian (J-27) diposting saat opname di-finalkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Header Opname ───────────────────────────────────────────────
        Schema::create('arunika_stok_opname', function (Blueprint $table) {
            $table->id();

            // Nomor opname unik — format: OPN-YYYYMM-NNNN
            $table->string('no_opname', 20)->unique();

            // Cabang/lokasi yang sedang diopname
            $table->foreignId('cabang_id')
                ->constrained('arunika_cabang');

            // Tanggal pelaksanaan opname fisik
            $table->date('tgl');

            // Status: draft = sedang diisi, final = sudah dikonfirmasi & jurnal diposting
            $table->enum('status', ['draft', 'final'])->default('draft');

            // Pengguna penanggung jawab opname
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by');

            $table->timestamps();
        });

        // ── Detail Opname (tanpa kolom selisih dulu) ───────────────────
        Schema::create('arunika_stok_opname_detail', function (Blueprint $table) {
            $table->id();

            // FK ke header opname
            $table->foreignId('opname_id')
                ->constrained('arunika_stok_opname')
                ->cascadeOnDelete();

            // Barang yang dihitung
            $table->foreignId('barang_id')
                ->constrained('arunika_barang');

            // Stok menurut catatan sistem sebelum opname
            $table->decimal('qty_sistem', 18, 2);

            // Stok hasil hitungan fisik
            $table->decimal('qty_fisik', 18, 2);

            // Kolom selisih & nilai_selisih akan ditambah via raw DDL di bawah
            // selisih = qty_fisik - qty_sistem (GENERATED STORED)

            // Nilai rupiah dari selisih (selisih × nilai_rata2)
            $table->decimal('nilai_selisih', 18, 2)->default(0);
        });

        // ── Tambah GENERATED COLUMN `selisih` via raw DDL (MariaDB) ────
        // Blueprint tidak mendukung GENERATED ALWAYS AS ... STORED secara penuh,
        // sehingga perlu raw ALTER TABLE.
        DB::statement(
            'ALTER TABLE arunika_stok_opname_detail '
            . 'ADD COLUMN `selisih` DECIMAL(18,2) '
            . 'GENERATED ALWAYS AS (`qty_fisik` - `qty_sistem`) STORED '
            . 'AFTER `qty_fisik`'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('arunika_stok_opname_detail');
        Schema::dropIfExists('arunika_stok_opname');
    }
};
