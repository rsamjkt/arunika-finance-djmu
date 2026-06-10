<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── arunika_import_batch ──────────────────────────────────────────
        Schema::create('arunika_import_batch', function (Blueprint $table) {
            $table->id();
            $table->string('no_batch', 20)->unique();   // IMP-YYYYMM-NNNN
            $table->foreignId('cabang_id')->constrained('arunika_cabang');
            $table->enum('jenis', [
                'kasir_harian', 'pemakaian_obat', 'mutasi_persediaan',
                'stok_awal', 'pembelian', 'ringkasan_keuangan',
            ]);
            $table->char('periode', 7);       // format YYYY-MM
            $table->string('nama_file', 255);
            $table->string('file_hash', 64);
            $table->integer('jml_baris')->default(0);
            $table->integer('jml_valid')->default(0);
            $table->integer('jml_gagal')->default(0);
            $table->enum('status', ['draft', 'tervalidasi', 'terposting', 'batal'])->default('draft');
            $table->dateTime('diposting_at')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();

            // Idempoten: cegah upload file yang sama untuk periode + jenis + cabang yang sama
            $table->unique(['cabang_id', 'jenis', 'periode', 'file_hash']);
        });

        // ── arunika_import_staging ────────────────────────────────────────
        Schema::create('arunika_import_staging', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('arunika_import_batch')->onDelete('cascade');
            $table->integer('baris_ke');
            $table->json('payload');
            $table->enum('status', ['valid', 'error'])->default('valid');
            $table->text('pesan_error')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['batch_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arunika_import_staging');
        Schema::dropIfExists('arunika_import_batch');
    }
};
