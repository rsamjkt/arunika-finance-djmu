<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Tabel arunika_akun_bank
 *
 * Menyimpan data akun bank/kas per cabang PT DJMU.
 * Setiap akun bank terhubung ke COA (arunika_coa) dan Cabang (arunika_cabang).
 */
return new class extends Migration
{
    /**
     * Jalankan migrasi.
     */
    public function up(): void
    {
        Schema::create('arunika_akun_bank', function (Blueprint $table) {
            $table->id();

            // Relasi ke cabang
            $table->foreignId('cabang_id')
                ->constrained('arunika_cabang')
                ->cascadeOnDelete()
                ->comment('Cabang pemilik akun bank/kas ini');

            // Identitas akun
            $table->string('kode_bank', 20)->comment('Kode singkat bank, mis: BCA, MANDIRI, KAS');
            $table->string('nama', 100)->comment('Nama akun bank atau nama kas');
            $table->string('no_rekening', 50)->nullable()->comment('Nomor rekening bank; null untuk akun kas');

            // Relasi ke COA
            $table->foreignId('coa_id')
                ->constrained('arunika_coa')
                ->comment('COA yang mewakili akun bank/kas ini (misal: 1111 Bank BCA)');

            // Saldo
            $table->decimal('saldo', 18, 2)->default(0)->comment('Saldo berjalan akun bank/kas');

            // Status
            $table->boolean('aktif')->default(true)->comment('Apakah akun bank/kas masih aktif digunakan');

            $table->timestamps();

            // Index
            $table->index('cabang_id');
            $table->index('aktif');
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('arunika_akun_bank');
    }
};
