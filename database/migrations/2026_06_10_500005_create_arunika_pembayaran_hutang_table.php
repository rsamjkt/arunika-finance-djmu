<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 5A — Tabel Pembayaran Hutang
 * arunika_pembayaran_hutang
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arunika_pembayaran_hutang', function (Blueprint $table) {
            $table->id();
            $table->string('no_bayar', 20)->unique();
            $table->foreignId('hutang_id')->constrained('arunika_hutang');
            $table->foreignId('akun_bank_id')->constrained('arunika_akun_bank');
            $table->date('tgl');
            $table->decimal('jumlah', 18, 2);
            $table->decimal('pph23', 18, 2)->default(0);
            $table->string('no_referensi', 50)->nullable();
            $table->unsignedBigInteger('jurnal_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('jurnal_id')->references('id')->on('arunika_jurnal')->nullOnDelete();
            $table->index(['hutang_id', 'tgl']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arunika_pembayaran_hutang');
    }
};
