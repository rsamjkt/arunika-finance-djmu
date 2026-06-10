<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 6A — Tabel Kasir Harian
 * arunika_kasir_harian + arunika_kasir_obat
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arunika_kasir_harian', function (Blueprint $table) {
            $table->id();
            $table->string('no_transaksi', 20)->unique();
            $table->foreignId('cabang_id')->constrained('arunika_cabang');
            $table->date('tgl');
            $table->enum('shift', ['P', 'S', 'M'])->default('P');
            $table->unsignedBigInteger('petugas_id');
            $table->string('pasien_ref', 20)->nullable();
            $table->string('nama_pasien', 100);
            $table->string('jadwal_hd', 10)->nullable();
            $table->enum('jaminan', ['BPJS', 'Swasta', 'Asuransi'])->default('BPJS');
            $table->decimal('tarif', 18, 2)->default(0);
            $table->decimal('total_obat', 18, 2)->default(0);
            $table->decimal('total_tagihan', 18, 2)->default(0);
            $table->decimal('cash', 18, 2)->default(0);
            $table->decimal('transfer', 18, 2)->default(0);
            $table->decimal('ar_bayar', 18, 2)->default(0);
            $table->decimal('ar_bulan_ini', 18, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->string('no_rawat', 20)->nullable();
            $table->unsignedBigInteger('jurnal_id')->nullable();
            $table->enum('status', ['final', 'void'])->default('final');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('jurnal_id')->references('id')->on('arunika_jurnal')->nullOnDelete();
            $table->index(['cabang_id', 'tgl', 'jaminan']);
            $table->index('pasien_ref');
            $table->index(['tgl', 'status']);
        });

        Schema::create('arunika_kasir_obat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kasir_id')->constrained('arunika_kasir_harian')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('arunika_barang');
            $table->enum('penjamin', ['PT', 'koperasi'])->default('PT');
            $table->decimal('qty', 18, 2);
            $table->decimal('harga', 18, 2);
            $table->decimal('jumlah', 18, 2);
            $table->decimal('hpp', 18, 2)->default(0);

            $table->index(['kasir_id', 'barang_id', 'penjamin']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arunika_kasir_obat');
        Schema::dropIfExists('arunika_kasir_harian');
    }
};
