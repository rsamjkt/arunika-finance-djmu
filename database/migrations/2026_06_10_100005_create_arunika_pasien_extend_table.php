<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Tabel arunika_pasien_extend
 *
 * Data tambahan pasien yang tidak ada di SIMRS Khanza.
 * Data utama pasien (nama, alamat, dll) dibaca langsung dari khanza.pasien (read-only).
 * Tabel ini hanya menyimpan data keuangan & jadwal tambahan bila diperlukan.
 *
 * Referensi silang ke Khanza via no_rkm_medis (tanpa FK lintas DB).
 */
return new class extends Migration
{
    /**
     * Jalankan migrasi.
     */
    public function up(): void
    {
        Schema::create('arunika_pasien_extend', function (Blueprint $table) {
            $table->id();

            // Referensi ke pasien Khanza (tanpa FK lintas DB)
            $table->string('no_rkm_medis', 20)->unique()->comment('No rekam medis dari Khanza — unik, tanpa FK lintas DB');

            // Cache nama untuk performa (hindari query ke Khanza tiap saat)
            $table->string('nama_cache', 150)->nullable()->comment('Cache nama pasien dari Khanza untuk tampilan cepat');

            // Jadwal dan jaminan
            $table->string('jadwal_hd', 50)->nullable()->comment('Jadwal HD, mis: Senin-Rabu-Jumat Shift1');
            $table->enum('jaminan_default', ['BPJS', 'Swasta', 'Asuransi'])
                ->nullable()
                ->comment('Jaminan default pasien ini untuk pengisian cepat kasir');

            // Catatan tambahan
            $table->text('catatan')->nullable()->comment('Catatan keuangan atau informasi khusus pasien');

            $table->timestamps();

            // Index
            $table->index('jaminan_default');
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('arunika_pasien_extend');
    }
};
