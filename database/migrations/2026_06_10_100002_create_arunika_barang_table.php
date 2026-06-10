<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Tabel arunika_barang
 *
 * Menyimpan master item/obat/BMHP yang diperjualbelikan atau digunakan
 * dalam layanan hemodialisa klinik PT DJMU.
 * Terhubung ke 3 COA: persediaan, HPP, pendapatan.
 */
return new class extends Migration
{
    /**
     * Jalankan migrasi.
     */
    public function up(): void
    {
        Schema::create('arunika_barang', function (Blueprint $table) {
            $table->id();

            // Identitas barang
            $table->string('kode', 30)->unique()->comment('Kode unik barang internal DJMU');
            $table->string('kode_khanza', 30)->nullable()->index()->comment('Kode item di SIMRS Khanza (read-only)');
            $table->string('nama', 150)->comment('Nama barang/item');
            $table->string('satuan', 20)->default('pcs')->comment('Satuan barang, mis: pcs, box, ampul, vial');
            $table->enum('kategori', ['Obat', 'BMHP', 'Consumable', 'Lab'])
                ->default('Obat')
                ->comment('Kategori barang: Obat=obat-obatan, BMHP=bahan medis habis pakai, Consumable=habis pakai umum, Lab=bahan laboratorium');

            // Harga
            $table->decimal('harga_beli', 18, 2)->default(0)->comment('Harga beli terakhir (moving average bila diaktifkan)');
            $table->decimal('harga_jual', 18, 2)->default(0)->comment('Harga jual standar ke pasien');

            // Relasi COA (3 akun berbeda per barang)
            $table->unsignedBigInteger('coa_persediaan_id')
                ->comment('COA persediaan barang ini, mis: 1131 Persediaan Obat');
            $table->unsignedBigInteger('coa_hpp_id')
                ->comment('COA HPP saat barang digunakan/dijual, mis: 5101 HPP Obat');
            $table->unsignedBigInteger('coa_pendapatan_id')
                ->comment('COA pendapatan saat barang dijual, mis: 4201 Pendapatan Obat');

            // Pajak & stok
            $table->boolean('kena_ppn')->default(false)->comment('Apakah penjualan barang ini dikenakan PPN');
            $table->decimal('min_stok', 18, 2)->default(0)->comment('Minimum stok sebelum peringatan reorder');

            // Status
            $table->boolean('aktif')->default(true)->comment('Apakah barang masih aktif digunakan');

            $table->timestamps();

            // Foreign key constraints
            $table->foreign('coa_persediaan_id')->references('id')->on('arunika_coa');
            $table->foreign('coa_hpp_id')->references('id')->on('arunika_coa');
            $table->foreign('coa_pendapatan_id')->references('id')->on('arunika_coa');

            // Index
            $table->index('kategori');
            $table->index('aktif');
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('arunika_barang');
    }
};
