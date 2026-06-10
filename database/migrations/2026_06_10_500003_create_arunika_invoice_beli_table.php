<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 5A — Tabel Invoice Pembelian
 * arunika_invoice_beli
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arunika_invoice_beli', function (Blueprint $table) {
            $table->id();
            $table->string('no_invoice', 20)->unique();
            $table->string('no_faktur_pajak', 30)->nullable();
            $table->foreignId('po_id')->nullable()->constrained('arunika_po')->nullOnDelete();
            $table->foreignId('vendor_id')->constrained('arunika_vendor');
            $table->date('tgl');
            $table->date('jatuh_tempo');
            $table->decimal('dpp', 18, 2)->default(0);
            $table->decimal('ppn', 18, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);
            $table->enum('status', ['open', 'partial', 'lunas', 'batal'])->default('open');
            $table->unsignedBigInteger('jurnal_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('jurnal_id')->references('id')->on('arunika_jurnal')->nullOnDelete();
            $table->index(['vendor_id', 'status']);
            $table->index(['tgl', 'jatuh_tempo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arunika_invoice_beli');
    }
};
