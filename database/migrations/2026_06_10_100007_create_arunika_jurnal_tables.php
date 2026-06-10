<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Tabel arunika_jurnal + arunika_jurnal_detail
 *
 * Inti pencatatan akuntansi double-entry. Setiap transaksi menghasilkan
 * satu header jurnal (arunika_jurnal) dan minimal dua baris detail
 * (arunika_jurnal_detail) dengan Σdebit = Σkredit.
 *
 * Semua posting WAJIB lewat JurnalService::posting() — tidak ada insert langsung.
 * Void = jurnal balik via JurnalService::void() — bukan delete.
 */
return new class extends Migration
{
    /**
     * Jalankan migrasi.
     */
    public function up(): void
    {
        // ── Tabel Header Jurnal ─────────────────────────────────────────────
        Schema::create('arunika_jurnal', function (Blueprint $table) {
            $table->id();

            // Nomor dokumen unik
            $table->string('no_jurnal', 20)->unique()->comment('Nomor jurnal: JRN-YYYYMM-NNNN, auto-generate');

            // Dimensi waktu & cabang
            $table->date('tgl')->comment('Tanggal transaksi jurnal');
            $table->foreignId('cabang_id')
                ->constrained('arunika_cabang')
                ->comment('Cabang terkait transaksi ini');

            // Deskripsi
            $table->text('deskripsi')->comment('Keterangan/uraian transaksi');

            // Tipe jurnal
            $table->enum('tipe', ['umum', 'penyesuaian', 'penutup', 'pembuka', 'koreksi'])
                ->default('umum')
                ->comment('umum=transaksi biasa, penyesuaian=AJE, penutup=closing, pembuka=opening, koreksi=reversing');

            // Sumber pembuatan
            $table->enum('sumber', ['manual', 'otomatis'])
                ->default('manual')
                ->comment('manual=input user, otomatis=dibuat oleh service modul lain');

            // Referensi ke dokumen sumber (polymorphic)
            $table->string('ref_type', 50)->nullable()->comment('Nama class/modul sumber, mis: kasir_harian, pembelian_faktur');
            $table->unsignedBigInteger('ref_id')->nullable()->comment('ID record di tabel sumber (ref_type)');

            // Status jurnal
            $table->enum('status', ['posted', 'void'])
                ->default('posted')
                ->comment('posted=aktif, void=telah dibatalkan via jurnal balik');

            // Referensi jurnal yang dibalik (untuk reversal)
            $table->unsignedBigInteger('reversal_of')->nullable()->comment('ID jurnal asli yang dibalik oleh jurnal ini');

            // Audit
            $table->unsignedBigInteger('user_id')->nullable()->comment('User yang memposting jurnal');
            $table->unsignedBigInteger('created_by')->nullable()->comment('User yang membuat record');
            $table->unsignedBigInteger('updated_by')->nullable()->comment('User yang terakhir mengubah record');

            $table->timestamps();

            // Self-referential FK untuk reversal_of
            $table->foreign('reversal_of')->references('id')->on('arunika_jurnal')->nullOnDelete();

            // Index performa
            $table->index('tgl');
            $table->index('cabang_id');
            $table->index(['ref_type', 'ref_id'], 'idx_jurnal_ref');
            $table->index('tipe');
            $table->index('status');
            $table->index(['tgl', 'cabang_id', 'tipe'], 'idx_jurnal_tgl_cabang_tipe');
        });

        // ── Tabel Detail Jurnal (Baris Debit/Kredit) ───────────────────────
        Schema::create('arunika_jurnal_detail', function (Blueprint $table) {
            $table->id();

            // Relasi ke header jurnal
            $table->foreignId('jurnal_id')
                ->constrained('arunika_jurnal')
                ->cascadeOnDelete()
                ->comment('Header jurnal induk');

            // Akun yang dipengaruhi
            $table->foreignId('coa_id')
                ->constrained('arunika_coa')
                ->comment('COA yang didebit/dikredit pada baris ini');

            // Nilai transaksi — salah satu harus > 0, tidak boleh keduanya > 0
            $table->decimal('debit', 18, 2)->default(0)->comment('Nominal debit; 0 bila baris ini adalah kredit');
            $table->decimal('kredit', 18, 2)->default(0)->comment('Nominal kredit; 0 bila baris ini adalah debit');

            // Keterangan baris
            $table->string('memo', 255)->nullable()->comment('Keterangan spesifik baris ini');

            $table->timestamps();

            // Index performa
            $table->index('jurnal_id');
            $table->index('coa_id');
            $table->index(['jurnal_id', 'coa_id'], 'idx_detail_jurnal_coa');
        });
    }

    /**
     * Batalkan migrasi — drop detail dulu karena ada FK ke jurnal.
     */
    public function down(): void
    {
        Schema::dropIfExists('arunika_jurnal_detail');
        Schema::dropIfExists('arunika_jurnal');
    }
};
