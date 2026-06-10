<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel arunika_stok_opname_detail.
 *
 * Detail per item barang dalam satu dokumen opname.
 * Kolom `selisih` adalah GENERATED COLUMN di MariaDB:
 *   selisih = qty_fisik - qty_sistem (positif = lebih, negatif = kurang).
 *
 * @property int    $id
 * @property int    $opname_id
 * @property int    $barang_id
 * @property float  $qty_sistem     Stok menurut catatan sistem
 * @property float  $qty_fisik      Stok hasil hitung fisik
 * @property float  $selisih        GENERATED: qty_fisik - qty_sistem (read-only)
 * @property float  $nilai_selisih  Nilai rupiah dari selisih (selisih × nilai_rata2)
 */
class StokOpnameDetail extends Model
{
    /** Nama tabel dengan prefix arunika_ wajib. */
    protected $table = 'arunika_stok_opname_detail';

    /** Tidak ada timestamps di tabel detail ini. */
    public $timestamps = false;

    /** Kolom yang boleh diisi massal (selisih dikecualikan karena GENERATED). */
    protected $fillable = [
        'opname_id',
        'barang_id',
        'qty_sistem',
        'qty_fisik',
        'nilai_selisih',
    ];

    /** Cast tipe data. */
    protected $casts = [
        'qty_sistem'    => 'decimal:2',
        'qty_fisik'     => 'decimal:2',
        'selisih'       => 'decimal:2',
        'nilai_selisih' => 'decimal:2',
    ];

    // ──────────────────────────────────────────────────────
    // Relasi
    // ──────────────────────────────────────────────────────

    /**
     * Header opname induk.
     */
    public function opname(): BelongsTo
    {
        return $this->belongsTo(StokOpname::class, 'opname_id');
    }

    /**
     * Barang yang diopname.
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    // ──────────────────────────────────────────────────────
    // Helper
    // ──────────────────────────────────────────────────────

    /**
     * Apakah ada selisih (stok fisik berbeda dengan sistem)?
     */
    public function adaSelisih(): bool
    {
        return (float) $this->selisih !== 0.0;
    }

    /**
     * Label selisih: "Lebih", "Kurang", atau "Sama".
     */
    public function labelSelisih(): string
    {
        $selisih = (float) $this->selisih;

        if ($selisih > 0) {
            return 'Lebih';
        } elseif ($selisih < 0) {
            return 'Kurang';
        }

        return 'Sama';
    }
}
