<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Tabel arunika_vendor
 *
 * Menyimpan data supplier/distributor yang memasok barang/obat
 * ke klinik PT DJMU. Digunakan dalam proses pembelian (PO & faktur).
 */
return new class extends Migration
{
    /**
     * Jalankan migrasi.
     */
    public function up(): void
    {
        Schema::create('arunika_vendor', function (Blueprint $table) {
            $table->id();

            // Identitas vendor
            $table->string('kode', 20)->unique()->comment('Kode unik vendor/supplier');
            $table->string('nama', 150)->comment('Nama perusahaan atau toko vendor');
            $table->text('alamat')->nullable()->comment('Alamat lengkap vendor');

            // Data perpajakan
            $table->string('npwp', 30)->nullable()->comment('Nomor Pokok Wajib Pajak vendor');
            $table->boolean('is_pkp')->default(false)->comment('Apakah vendor merupakan Pengusaha Kena Pajak (PKP)');

            // Syarat pembayaran
            $table->integer('term_pembayaran_hari')->default(30)->comment('Jangka waktu pembayaran faktur dalam hari (mis: 30, 45, 60)');

            // Kontak
            $table->string('kontak', 100)->nullable()->comment('Nama person kontak di vendor');
            $table->string('telp', 30)->nullable()->comment('Nomor telepon/WA vendor');
            $table->string('email', 100)->nullable()->comment('Email vendor untuk korespondensi');

            // Relasi COA hutang dagang (nullable agar bisa insert tanpa COA seeder terlebih dahulu)
            $table->unsignedBigInteger('coa_hutang_id')
                ->nullable()
                ->comment('COA hutang usaha default vendor ini, biasanya 2101 Hutang Usaha');

            // Status
            $table->boolean('aktif')->default(true)->comment('Apakah vendor masih aktif bertransaksi');

            $table->timestamps();

            // Foreign key ke COA (nullable)
            $table->foreign('coa_hutang_id')->references('id')->on('arunika_coa')->nullOnDelete();

            // Index
            $table->index('aktif');
            $table->index('is_pkp');
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('arunika_vendor');
    }
};
