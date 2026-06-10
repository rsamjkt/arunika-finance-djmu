<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 5A — Tabel Penerimaan Barang (GR)
 * arunika_penerimaan + arunika_penerimaan_detail
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arunika_penerimaan', function (Blueprint $table) {
            $table->id();
            $table->string('no_gr', 20)->unique();
            $table->foreignId('po_id')->constrained('arunika_po');
            $table->foreignId('cabang_id')->constrained('arunika_cabang');
            $table->date('tgl');
            $table->enum('status', ['draft', 'final'])->default('draft');
            $table->unsignedBigInteger('jurnal_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('jurnal_id')->references('id')->on('arunika_jurnal')->nullOnDelete();
            $table->index(['po_id', 'status']);
            $table->index(['cabang_id', 'tgl']);
        });

        Schema::create('arunika_penerimaan_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penerimaan_id')->constrained('arunika_penerimaan')->cascadeOnDelete();
            $table->foreignId('po_detail_id')->constrained('arunika_po_detail');
            $table->foreignId('barang_id')->constrained('arunika_barang');
            $table->decimal('qty', 18, 2);
            $table->decimal('nilai', 18, 2);

            $table->index(['penerimaan_id', 'barang_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arunika_penerimaan_detail');
        Schema::dropIfExists('arunika_penerimaan');
    }
};
