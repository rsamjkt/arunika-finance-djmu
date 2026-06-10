<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: arunika_stok
 *
 * Menyimpan saldo stok barang per lokasi/cabang.
 * Kombinasi (barang_id, cabang_id) bersifat unik — satu baris per item per cabang.
 * Nilai rata-rata dihitung dengan metode moving average.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arunika_stok', function (Blueprint $table) {
            $table->id();

            // Referensi ke master barang
            $table->foreignId('barang_id')
                ->constrained('arunika_barang')
                ->cascadeOnDelete();

            // Referensi ke cabang/lokasi penyimpanan
            $table->foreignId('cabang_id')
                ->constrained('arunika_cabang')
                ->cascadeOnDelete();

            // Kuantitas stok saat ini
            $table->decimal('qty', 18, 2)->default(0);

            // Nilai rata-rata per unit (moving average cost)
            $table->decimal('nilai_rata2', 18, 2)->default(0);

            $table->timestamps();

            // Satu record per barang per cabang
            $table->unique(['barang_id', 'cabang_id']);

            // Index untuk query laporan per cabang
            $table->index('cabang_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arunika_stok');
    }
};
