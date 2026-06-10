<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── arunika_khanza_map ────────────────────────────────────────────
        Schema::create('arunika_khanza_map', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabang_id')->constrained('arunika_cabang');
            $table->enum('entitas', ['barang', 'jaminan', 'tindakan', 'pasien']);
            $table->string('kode_lokal', 50);
            $table->string('kode_khanza', 50);
            $table->text('catatan')->nullable();
            $table->timestamps();

            // Kode Khanza unik per cabang + entitas (karena 3 DB Khanza terpisah)
            $table->unique(['cabang_id', 'entitas', 'kode_khanza']);
        });

        // ── arunika_rekonsiliasi_log ──────────────────────────────────────
        Schema::create('arunika_rekonsiliasi_log', function (Blueprint $table) {
            $table->id();
            $table->enum('jenis', ['tindakan', 'pasien', 'obat', 'persediaan']);
            $table->char('periode', 7);   // format YYYY-MM
            $table->foreignId('cabang_id')->nullable()->constrained('arunika_cabang');
            $table->decimal('nilai_app', 18, 2);
            $table->decimal('nilai_khanza', 18, 2);
            $table->decimal('selisih', 18, 2);
            $table->enum('status', ['cocok', 'selisih', 'tidak_ada']);
            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamp('created_at')->useCurrent();
            // tidak ada updated_at (log immutable)
        });

        // ── arunika_sync_log ──────────────────────────────────────────────
        Schema::create('arunika_sync_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabang_id')->constrained('arunika_cabang');
            $table->string('khanza_connection', 30);
            $table->string('jenis', 50);
            $table->dateTime('mulai');
            $table->dateTime('selesai')->nullable();
            $table->integer('jml_data')->default(0);
            $table->enum('status', ['sukses', 'gagal'])->default('sukses');
            $table->text('pesan')->nullable();
            $table->timestamp('created_at')->useCurrent();
            // tidak ada updated_at (log immutable)
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arunika_sync_log');
        Schema::dropIfExists('arunika_rekonsiliasi_log');
        Schema::dropIfExists('arunika_khanza_map');
    }
};
