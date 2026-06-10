<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Tabel arunika_closing_periode
 *
 * Menyimpan status buka/tutup periode akuntansi per bulan per tahun.
 * JurnalService mengecek tabel ini sebelum menerima posting.
 * Periode Closed hanya bisa menerima jurnal tipe 'penutup' atau 'pembuka'.
 */
return new class extends Migration
{
    /**
     * Jalankan migrasi.
     */
    public function up(): void
    {
        Schema::create('arunika_closing_periode', function (Blueprint $table) {
            $table->id();

            // Dimensi periode
            $table->smallInteger('tahun')->unsigned()->comment('Tahun periode, mis: 2026');
            $table->tinyInteger('bulan')->unsigned()->comment('Bulan periode 1-12');

            // Status periode
            $table->enum('status', ['Open', 'Closed'])
                ->default('Open')
                ->comment('Open = masih bisa posting; Closed = tidak bisa posting kecuali tipe penutup/pembuka');

            // Audit
            $table->timestamp('ditutup_pada')->nullable()->comment('Waktu periode ditutup');
            $table->foreignId('ditutup_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->comment('User yang menutup periode ini');

            $table->timestamps();

            // Satu record per tahun-bulan
            $table->unique(['tahun', 'bulan'], 'uq_closing_periode');

            // Index
            $table->index(['tahun', 'bulan', 'status']);
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('arunika_closing_periode');
    }
};
