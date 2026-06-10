<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model untuk tabel arunika_stok_opname.
 *
 * Header dokumen opname stok (inventarisasi fisik per cabang).
 * Status draft = sedang diisi; final = dikonfirmasi dan jurnal J-27 sudah diposting.
 *
 * @property int    $id
 * @property string $no_opname
 * @property int    $cabang_id
 * @property string $tgl
 * @property string $status     draft|final
 * @property int    $user_id
 * @property int    $created_by
 * @property int    $updated_by
 */
class StokOpname extends Model
{
    /** Nama tabel dengan prefix arunika_ wajib. */
    protected $table = 'arunika_stok_opname';

    /** Kolom yang boleh diisi massal. */
    protected $fillable = [
        'no_opname',
        'cabang_id',
        'tgl',
        'status',
        'user_id',
        'created_by',
        'updated_by',
    ];

    /** Cast tipe data. */
    protected $casts = [
        'tgl' => 'date',
    ];

    // ──────────────────────────────────────────────────────
    // Relasi
    // ──────────────────────────────────────────────────────

    /**
     * Cabang tempat opname dilakukan.
     */
    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    /**
     * Semua baris detail opname (per item barang).
     */
    public function details(): HasMany
    {
        return $this->hasMany(StokOpnameDetail::class, 'opname_id');
    }

    // ──────────────────────────────────────────────────────
    // Helper
    // ──────────────────────────────────────────────────────

    /**
     * Apakah opname masih bisa diedit?
     */
    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /**
     * Total nilai selisih positif (lebih dari sistem).
     */
    public function totalSelisihLebih(): float
    {
        return $this->details->where('selisih', '>', 0)->sum('nilai_selisih');
    }

    /**
     * Total nilai selisih negatif (kurang dari sistem).
     */
    public function totalSelisihKurang(): float
    {
        return abs($this->details->where('selisih', '<', 0)->sum('nilai_selisih'));
    }
}
