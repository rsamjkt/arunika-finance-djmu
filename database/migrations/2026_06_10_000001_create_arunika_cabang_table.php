<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Tabel arunika_cabang
 *
 * Menyimpan data master cabang PT DJMU (DKC Diatrans Kidney Care).
 * 4 cabang: 3 pakai SIMRS Khanza (read-only) + 1 non-Khanza (import Excel/CSV).
 */
return new class extends Migration
{
    /**
     * Jalankan migrasi.
     */
    public function up(): void
    {
        Schema::create('arunika_cabang', function (Blueprint $table) {
            // Kolom identitas
            $table->id();
            $table->string('kode', 20)->unique()->comment('Kode unik cabang, contoh: KMNU, YGDI, HT, ANGR');
            $table->string('nama', 100)->comment('Nama lengkap cabang');

            // Tipe & fungsi cabang
            $table->enum('tipe', ['klinik', 'mitra', 'gudang_pusat'])
                ->default('klinik')
                ->comment('Tipe entitas cabang');
            $table->boolean('is_cost_center')->default(true)
                ->comment('Apakah cabang ini adalah cost center akuntansi');

            // Sumber data & integrasi Khanza
            $table->enum('sumber_data', ['khanza', 'import', 'manual'])
                ->default('khanza')
                ->comment('Asal data: khanza=SIMRS, import=Excel/CSV, manual=input langsung');
            $table->string('khanza_connection', 50)->nullable()
                ->comment('Nama koneksi Laravel (khanza_kmnu/ygdi/hangtuah); NULL jika non-Khanza');

            // Informasi kontak
            $table->text('alamat')->nullable();
            $table->string('telp', 30)->nullable();

            // Status
            $table->boolean('aktif')->default(true)->comment('Cabang aktif/tidak aktif');

            $table->timestamps();

            // Index untuk query cepat
            $table->index('sumber_data');
            $table->index('aktif');
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('arunika_cabang');
    }
};
