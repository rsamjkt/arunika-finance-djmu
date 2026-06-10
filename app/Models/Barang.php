<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel arunika_barang.
 *
 * Mewakili master item/obat/BMHP yang diperjualbelikan atau digunakan
 * dalam layanan hemodialisa. Setiap barang memiliki 3 akun COA:
 * persediaan, HPP, dan pendapatan.
 *
 * @property int    $id
 * @property string $kode
 * @property string|null $kode_khanza
 * @property string $nama
 * @property string $satuan
 * @property string $kategori     Obat|BMHP|Consumable|Lab
 * @property float  $harga_beli
 * @property float  $harga_jual
 * @property int    $coa_persediaan_id
 * @property int    $coa_hpp_id
 * @property int    $coa_pendapatan_id
 * @property bool   $kena_ppn
 * @property float  $min_stok
 * @property bool   $aktif
 */
class Barang extends Model
{
    /** Nama tabel dengan prefix arunika_ wajib. */
    protected $table = 'arunika_barang';

    /** Kolom yang boleh diisi massal. */
    protected $fillable = [
        'kode',
        'kode_khanza',
        'nama',
        'satuan',
        'kategori',
        'harga_beli',
        'harga_jual',
        'coa_persediaan_id',
        'coa_hpp_id',
        'coa_pendapatan_id',
        'kena_ppn',
        'min_stok',
        'aktif',
    ];

    /** Cast tipe data. */
    protected $casts = [
        'harga_beli'  => 'decimal:2',
        'harga_jual'  => 'decimal:2',
        'min_stok'    => 'decimal:2',
        'kena_ppn'    => 'boolean',
        'aktif'       => 'boolean',
    ];

    // ──────────────────────────────────────────────────────
    // Relasi COA
    // ──────────────────────────────────────────────────────

    /**
     * COA persediaan barang ini (mis: 1131 Persediaan Obat).
     */
    public function coaPersediaan(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_persediaan_id');
    }

    /**
     * COA HPP saat barang digunakan/dijual (mis: 5101 HPP Obat).
     */
    public function coaHpp(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_hpp_id');
    }

    /**
     * COA pendapatan saat barang dijual (mis: 4201 Pendapatan Obat).
     */
    public function coaPendapatan(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_pendapatan_id');
    }

    // ──────────────────────────────────────────────────────
    // Scope Query
    // ──────────────────────────────────────────────────────

    /**
     * Scope: hanya barang yang aktif.
     */
    public function scopeAktif(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * Scope: filter berdasarkan kategori.
     */
    public function scopeKategori(\Illuminate\Database\Eloquent\Builder $query, string $kategori): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('kategori', $kategori);
    }

    // ──────────────────────────────────────────────────────
    // Helper
    // ──────────────────────────────────────────────────────

    /**
     * Label kategori barang untuk tampilan.
     */
    public function labelKategori(): string
    {
        return match ($this->kategori) {
            'Obat'       => 'Obat-obatan',
            'BMHP'       => 'Bahan Medis Habis Pakai',
            'Consumable' => 'Consumable Umum',
            'Lab'        => 'Bahan Laboratorium',
            default      => $this->kategori,
        };
    }

    /**
     * Apakah stok minimal sudah dipenuhi?
     * (Perlu join ke arunika_stok untuk qty aktual)
     */
    public function butuhReorder(float $qtyAktual): bool
    {
        return $qtyAktual <= $this->min_stok;
    }
}
