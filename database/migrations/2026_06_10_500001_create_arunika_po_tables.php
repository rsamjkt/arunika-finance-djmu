<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 5A — Tabel PO & PO Detail
 * arunika_po + arunika_po_detail
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arunika_po', function (Blueprint $table) {
            $table->id();
            $table->string('no_po', 20)->unique();
            $table->foreignId('vendor_id')->constrained('arunika_vendor');
            $table->foreignId('cabang_id')->constrained('arunika_cabang');
            $table->date('tgl');
            $table->date('tgl_dibutuhkan')->nullable();
            $table->enum('status', ['draft', 'approved', 'partial', 'closed', 'batal'])->default('draft');
            $table->decimal('total_dpp', 18, 2)->default(0);
            $table->decimal('total_ppn', 18, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);
            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('approver_id')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->index(['vendor_id', 'status']);
            $table->index(['cabang_id', 'tgl']);
        });

        Schema::create('arunika_po_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('po_id')->constrained('arunika_po')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('arunika_barang');
            $table->decimal('qty', 18, 2);
            $table->string('satuan', 10)->default('pcs');
            $table->decimal('harga', 18, 2);
            $table->decimal('diskon', 5, 2)->default(0);
            $table->decimal('subtotal', 18, 2);
            $table->decimal('ppn', 18, 2)->default(0);
            $table->decimal('qty_diterima', 18, 2)->default(0);

            $table->index(['po_id', 'barang_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arunika_po_detail');
        Schema::dropIfExists('arunika_po');
    }
};
