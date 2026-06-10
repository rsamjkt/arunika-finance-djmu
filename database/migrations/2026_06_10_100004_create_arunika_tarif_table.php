<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Tabel arunika_tarif
 *
 * Menyimpan tarif tindakan HD per jenis jaminan per cabang.
 * Bila cabang_id NULL, tarif berlaku untuk semua cabang (default).
 * Tarif berlaku mulai tanggal tertentu (berlaku_mulai).
 */
return new class extends Migration
{
    /**
     * Jalankan migrasi.
     */
    public function up(): void
    {
        Schema::create('arunika_tarif', function (Blueprint $table) {
            $table->id();

            // Klasifikasi tarif
            $table->enum('jenis', ['Tindakan', 'Lab', 'Lainnya'])
                ->default('Tindakan')
                ->comment('Jenis tarif: Tindakan HD, Lab, atau Lainnya');
            $table->enum('jaminan', ['BPJS', 'Swasta', 'Asuransi'])
                ->default('BPJS')
                ->comment('Jenis jaminan pasien yang berlaku tarif ini');

            // Identitas tarif
            $table->string('kode', 30)->comment('Kode tarif, mis: HD-BPJS, HD-SWT');
            $table->string('nama', 150)->comment('Nama/deskripsi tarif');
            $table->decimal('tarif', 18, 2)->comment('Nominal tarif dalam rupiah');

            // Dimensi cabang (NULL = berlaku semua cabang)
            $table->foreignId('cabang_id')
                ->nullable()
                ->constrained('arunika_cabang')
                ->nullOnDelete()
                ->comment('Cabang khusus; NULL berarti berlaku untuk semua cabang');

            // Relasi COA pendapatan
            $table->unsignedBigInteger('coa_pendapatan_id')
                ->comment('COA pendapatan yang dikreditkan saat tindakan ini, mis: 4101 Pendapatan HD-BPJS');

            // Periode berlaku
            $table->date('berlaku_mulai')->comment('Tanggal mulai berlakunya tarif ini');

            // Status
            $table->boolean('aktif')->default(true)->comment('Apakah tarif ini masih aktif digunakan');

            $table->timestamps();

            // Foreign key ke COA
            $table->foreign('coa_pendapatan_id')->references('id')->on('arunika_coa');

            // Index
            $table->index(['jenis', 'jaminan', 'cabang_id']);
            $table->index('aktif');
            $table->index('berlaku_mulai');
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('arunika_tarif');
    }
};
