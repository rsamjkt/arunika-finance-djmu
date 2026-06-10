<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 6A — Tabel Piutang Pasien & Pembayaran Piutang
 * arunika_piutang_pasien + arunika_pembayaran_piutang
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arunika_piutang_pasien', function (Blueprint $table) {
            $table->id();
            $table->string('pasien_ref', 20);
            $table->string('nama_pasien', 100);
            $table->foreignId('cabang_id')->constrained('arunika_cabang');
            $table->char('periode', 7); // YYYY-MM
            $table->decimal('jumlah', 18, 2);
            $table->decimal('sisa', 18, 2);
            $table->enum('status', ['belum', 'sebagian', 'lunas'])->default('belum');
            $table->unsignedBigInteger('kasir_id')->nullable();
            $table->timestamps();

            $table->foreign('kasir_id')->references('id')->on('arunika_kasir_harian')->nullOnDelete();
            $table->index('pasien_ref');
            $table->index(['cabang_id', 'periode', 'status']);
        });

        Schema::create('arunika_pembayaran_piutang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('piutang_id')->constrained('arunika_piutang_pasien');
            $table->foreignId('akun_bank_id')->constrained('arunika_akun_bank');
            $table->date('tgl');
            $table->decimal('jumlah', 18, 2);
            $table->string('no_referensi', 50)->nullable();
            $table->unsignedBigInteger('jurnal_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('jurnal_id')->references('id')->on('arunika_jurnal')->nullOnDelete();
            $table->index(['piutang_id', 'tgl']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arunika_pembayaran_piutang');
        Schema::dropIfExists('arunika_piutang_pasien');
    }
};
