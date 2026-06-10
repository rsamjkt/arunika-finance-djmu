<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: arunika_stok_mutasi
 *
 * Mencatat SEMUA pergerakan stok: masuk, keluar, transfer antar-cabang,
 * pemakaian, opname, dan retur. Ini adalah audit trail lengkap mutasi stok.
 *
 * Status in_transit digunakan untuk transfer antar-cabang sebelum diterima
 * (J-24 keluar asal → J-25 masuk tujuan). Stok tujuan BELUM bertambah
 * selama masih in_transit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arunika_stok_mutasi', function (Blueprint $table) {
            $table->id();

            // Nomor mutasi unik — format: MUT-YYYYMM-NNNN
            $table->string('no_mutasi', 20)->unique();

            // Barang yang mengalami mutasi
            $table->foreignId('barang_id')
                ->constrained('arunika_barang');

            // Cabang asal (NULL untuk barang masuk dari pembelian)
            $table->foreignId('cabang_asal_id')
                ->nullable()
                ->constrained('arunika_cabang');

            // Cabang tujuan (NULL untuk barang keluar/pemakaian)
            $table->foreignId('cabang_tujuan_id')
                ->nullable()
                ->constrained('arunika_cabang');

            // Tipe mutasi stok
            $table->enum('tipe', ['masuk', 'keluar', 'transfer', 'pemakaian', 'opname', 'retur']);

            // Status — in_transit khusus untuk transfer antar-cabang yang belum diterima
            $table->enum('status', ['tersedia', 'in_transit', 'diterima', 'batal'])->default('tersedia');

            // Kuantitas yang dikirim/dimutasi
            $table->decimal('qty', 18, 2);

            // Kuantitas yang benar-benar diterima (untuk transfer, bisa beda karena susut/rusak)
            $table->decimal('qty_diterima', 18, 2)->nullable();

            // Nilai total mutasi (qty × nilai_rata2 saat mutasi)
            $table->decimal('nilai', 18, 2);

            // Referensi dokumen sumber (polimorfik: penerimaan, kasir, po, dll)
            $table->string('ref_type', 50)->nullable();
            $table->unsignedBigInteger('ref_id')->nullable();

            // Tanggal pengiriman dan penerimaan
            $table->date('tgl_kirim');
            $table->date('tgl_terima')->nullable();

            // Keterangan tambahan
            $table->text('keterangan')->nullable();

            // FK ke jurnal akuntansi yang terkait (boleh NULL bila belum diposting)
            $table->unsignedBigInteger('jurnal_id')->nullable();
            $table->foreign('jurnal_id')->references('id')->on('arunika_jurnal');

            // Pengguna yang membuat mutasi
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by');

            $table->timestamps();

            // Index gabungan untuk query filter laporan persediaan
            $table->index(['barang_id', 'cabang_asal_id', 'cabang_tujuan_id', 'status', 'tipe'],
                'idx_stok_mutasi_filter');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arunika_stok_mutasi');
    }
};
