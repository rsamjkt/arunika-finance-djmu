<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('arunika_penyusutan_log')) {
            Schema::create('arunika_penyusutan_log', function (Blueprint $table) {
                $table->id();
                $table->foreignId('aset_id')->constrained('arunika_aset_tetap');
                $table->tinyInteger('periode_bulan')->unsigned();
                $table->smallInteger('periode_tahun')->unsigned();
                $table->decimal('nilai_penyusutan', 18, 2);
                $table->decimal('akumulasi', 18, 2);
                $table->decimal('nilai_buku', 18, 2);
                $table->foreignId('jurnal_id')->constrained('arunika_jurnal');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamps();
            });
        }

        // Idempoten: tambah unique constraint (cegah penyusutan dobel per periode per aset)
        // Gunakan DB::statement agar aman di MariaDB dan bisa dijalankan idempoten
        try {
            \Illuminate\Support\Facades\DB::statement('
                ALTER TABLE arunika_penyusutan_log
                ADD UNIQUE KEY uq_penyusutan_aset_periode (aset_id, periode_bulan, periode_tahun)
            ');
        } catch (\Exception $e) {
            // Constraint sudah ada — abaikan
            if (! str_contains($e->getMessage(), 'Duplicate key') &&
                ! str_contains($e->getMessage(), 'already exists')) {
                throw $e;
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('arunika_penyusutan_log');
    }
};
