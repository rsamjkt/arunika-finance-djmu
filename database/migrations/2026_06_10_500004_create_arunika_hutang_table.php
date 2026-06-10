<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 5A — Tabel Hutang Usaha
 * arunika_hutang
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arunika_hutang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('arunika_invoice_beli')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained('arunika_vendor');
            $table->decimal('jumlah', 18, 2);
            $table->decimal('sisa', 18, 2);
            $table->date('jatuh_tempo');
            $table->enum('status', ['belum', 'sebagian', 'lunas'])->default('belum');
            $table->enum('sumber', ['Pembelian', 'Manual'])->default('Pembelian');
            $table->timestamps();

            $table->index(['vendor_id', 'status', 'jatuh_tempo']);
            $table->index('sumber');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arunika_hutang');
    }
};
