<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Tabel arunika_setting
 *
 * Parameter & konfigurasi sistem aplikasi DJMU Finance.
 * Nilai disimpan sebagai JSON/text agar fleksibel.
 * Contoh: ppn_persen=11, pph23_persen=2, batas_approval_po=5000000, metode_hpp=moving_average
 */
return new class extends Migration
{
    /**
     * Jalankan migrasi.
     */
    public function up(): void
    {
        Schema::create('arunika_setting', function (Blueprint $table) {
            $table->id();

            // Key-value store
            $table->string('key', 100)->unique()->comment('Nama parameter, contoh: ppn_persen, batas_approval_po');
            $table->text('value')->nullable()->comment('Nilai parameter, bisa berupa JSON atau teks biasa');
            $table->string('grup', 50)->default('umum')
                ->comment('Grup parameter: umum, pajak, keuangan, sistem, dll');
            $table->text('keterangan')->nullable()->comment('Penjelasan setting ini');

            $table->timestamps();

            // Index untuk query cepat per grup
            $table->index('grup');
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('arunika_setting');
    }
};
