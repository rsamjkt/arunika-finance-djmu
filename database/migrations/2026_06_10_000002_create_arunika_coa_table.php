<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Tabel arunika_coa
 *
 * Bagan Akun (Chart of Accounts) untuk akuntansi double-entry PT DJMU.
 * Hierarki akun via self-referential parent_id.
 * Kode 4 digit, hierarki via prefix (mis. 1000=ASET, 11xx=ASET LANCAR, 1101=Kas Besar).
 */
return new class extends Migration
{
    /**
     * Jalankan migrasi.
     */
    public function up(): void
    {
        Schema::create('arunika_coa', function (Blueprint $table) {
            $table->id();

            // Kode & nama akun
            $table->string('kode_akun', 10)->unique()->comment('Kode akun, mis. 1101, 2101, 6121');
            $table->string('nama_akun', 150)->comment('Nama akun dalam bahasa Indonesia');

            // Klasifikasi akun
            $table->enum('tipe', [
                'Aset',
                'Kewajiban',
                'Modal',
                'Pendapatan',
                'HPP',
                'Beban',
                'NonOperasional',
            ])->comment('Tipe/kategori akun');

            // Hierarki (self-referential)
            $table->unsignedBigInteger('parent_id')->nullable()
                ->comment('FK ke arunika_coa.id; NULL = akun level teratas');
            $table->tinyInteger('level')->unsigned()->default(1)
                ->comment('Level hirarki: 1=grup, 2=sub-grup, 3=akun detail');

            // Aturan akuntansi
            $table->enum('saldo_normal', ['D', 'K'])
                ->comment('Saldo normal: D=Debit (Aset/Beban/HPP), K=Kredit (Kewajiban/Modal/Pendapatan)');
            $table->boolean('is_kontra')->default(false)
                ->comment('Akun kontra (mis. Akumulasi Penyusutan, Cadangan Kerugian Piutang)');

            // Status
            $table->boolean('aktif')->default(true)->comment('Akun aktif/tidak aktif');

            $table->timestamps();

            // Index untuk performa query
            $table->index('kode_akun');
            $table->index('tipe');
            $table->index('parent_id');

            // FK ke diri sendiri
            $table->foreign('parent_id')->references('id')->on('arunika_coa')->nullOnDelete();
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('arunika_coa');
    }
};
