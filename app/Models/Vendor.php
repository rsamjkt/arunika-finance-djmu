<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel arunika_vendor.
 *
 * Mewakili supplier/distributor yang memasok barang/obat ke klinik PT DJMU.
 * Digunakan dalam proses pembelian (PO & faktur pembelian).
 *
 * @property int         $id
 * @property string      $kode
 * @property string      $nama
 * @property string|null $alamat
 * @property string|null $npwp
 * @property bool        $is_pkp
 * @property int         $term_pembayaran_hari
 * @property string|null $kontak
 * @property string|null $telp
 * @property string|null $email
 * @property int         $coa_hutang_id
 * @property bool        $aktif
 */
class Vendor extends Model
{
    /** Nama tabel dengan prefix arunika_ wajib. */
    protected $table = 'arunika_vendor';

    /** Kolom yang boleh diisi massal. */
    protected $fillable = [
        'kode',
        'nama',
        'alamat',
        'npwp',
        'is_pkp',
        'term_pembayaran_hari',
        'kontak',
        'telp',
        'email',
        'coa_hutang_id',
        'aktif',
    ];

    /** Cast tipe data. */
    protected $casts = [
        'is_pkp' => 'boolean',
        'aktif'  => 'boolean',
        'term_pembayaran_hari' => 'integer',
    ];

    // ──────────────────────────────────────────────────────
    // Relasi
    // ──────────────────────────────────────────────────────

    /**
     * COA hutang usaha default vendor ini (biasanya 2101 Hutang Usaha).
     */
    public function coaHutang(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_hutang_id');
    }

    // ──────────────────────────────────────────────────────
    // Scope Query
    // ──────────────────────────────────────────────────────

    /**
     * Scope: hanya vendor yang aktif.
     */
    public function scopeAktif(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * Scope: hanya vendor PKP (Pengusaha Kena Pajak).
     */
    public function scopePkp(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('is_pkp', true);
    }

    // ──────────────────────────────────────────────────────
    // Helper
    // ──────────────────────────────────────────────────────

    /**
     * Jatuh tempo pembayaran faktur dari tanggal tertentu.
     */
    public function jatuhTempo(\DateTime $tglFaktur): \DateTime
    {
        $jatuhTempo = clone $tglFaktur;
        $jatuhTempo->modify("+{$this->term_pembayaran_hari} days");
        return $jatuhTempo;
    }
}
