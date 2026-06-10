<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arunika_aset_tetap', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 100);
            $table->enum('kategori', [
                'Tanah', 'Bangunan', 'MesinHD', 'InstalasiRO',
                'PeralatanMedis', 'PeralatanKantor', 'Kendaraan',
            ]);
            $table->foreignId('cabang_id')->constrained('arunika_cabang');
            $table->date('tgl_perolehan');
            $table->decimal('harga_perolehan', 18, 2);
            $table->decimal('nilai_residu', 18, 2)->default(0);
            $table->integer('umur_ekonomis_bulan');
            $table->enum('metode', ['garis_lurus'])->default('garis_lurus');
            $table->foreignId('coa_aset_id')->constrained('arunika_coa');
            $table->foreignId('coa_akum_penyusutan_id')->constrained('arunika_coa');
            $table->foreignId('coa_beban_penyusutan_id')->constrained('arunika_coa');
            $table->enum('status', ['aktif', 'dilepas'])->default('aktif');
            $table->bigInteger('jurnal_perolehan_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        // GENERATED STORED column — MariaDB syntax via raw DDL
        DB::statement('
            ALTER TABLE arunika_aset_tetap
            ADD COLUMN penyusutan_per_bulan DECIMAL(18,2)
            AS ((harga_perolehan - nilai_residu) / umur_ekonomis_bulan) STORED
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('arunika_aset_tetap');
    }
};
