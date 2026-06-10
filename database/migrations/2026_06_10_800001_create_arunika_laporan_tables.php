<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── arunika_pajak_periode ─────────────────────────────────────────
        Schema::create('arunika_pajak_periode', function (Blueprint $table) {
            $table->id();
            $table->char('periode', 7);   // format YYYY-MM
            $table->enum('jenis', ['PPN', 'PPh23', 'PPhBadan']);
            $table->decimal('ppn_masukan', 18, 2)->default(0);
            $table->decimal('ppn_keluaran', 18, 2)->default(0);
            $table->decimal('kurang_lebih_bayar', 18, 2)->default(0);
            $table->enum('status', ['draft', 'disetor'])->default('draft');
            $table->bigInteger('jurnal_id')->nullable();
            $table->date('tgl_setor')->nullable();
            $table->timestamps();

            $table->unique(['periode', 'jenis']);
        });

        // ── arunika_laporan_mapping ───────────────────────────────────────
        Schema::create('arunika_laporan_mapping', function (Blueprint $table) {
            $table->id();
            $table->enum('laporan', ['LR', 'Neraca', 'ArusKas', 'PerubahanModal']);
            $table->string('bagian', 100);
            $table->integer('urutan');
            $table->string('label', 200);
            $table->string('coa_prefix', 10)->nullable();
            $table->bigInteger('coa_id')->nullable();
            $table->enum('sisi', ['D', 'K'])->default('D');
            $table->enum('operasi', ['sum', 'subtract'])->default('sum');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arunika_laporan_mapping');
        Schema::dropIfExists('arunika_pajak_periode');
    }
};
