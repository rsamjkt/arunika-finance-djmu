<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel arunika_jurnal_detail (baris debit/kredit).
 *
 * Setiap baris mewakili satu entri debit ATAU kredit terhadap satu COA.
 * Constraint: tidak boleh debit dan kredit keduanya > 0 dalam satu baris.
 * Σdebit seluruh baris = Σkredit seluruh baris (divalidasi di JurnalService).
 *
 * @property int         $id
 * @property int         $jurnal_id
 * @property int         $coa_id
 * @property float       $debit
 * @property float       $kredit
 * @property string|null $memo
 */
class JurnalDetail extends Model
{
    /** Nama tabel dengan prefix arunika_ wajib. */
    protected $table = 'arunika_jurnal_detail';

    /** Kolom yang boleh diisi massal. */
    protected $fillable = [
        'jurnal_id',
        'coa_id',
        'debit',
        'kredit',
        'memo',
    ];

    /** Cast tipe data. */
    protected $casts = [
        'debit'  => 'decimal:2',
        'kredit' => 'decimal:2',
    ];

    // ──────────────────────────────────────────────────────
    // Relasi
    // ──────────────────────────────────────────────────────

    /**
     * Header jurnal induk baris ini.
     */
    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(Jurnal::class, 'jurnal_id');
    }

    /**
     * COA yang dipengaruhi baris ini.
     */
    public function coa(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_id');
    }

    // ──────────────────────────────────────────────────────
    // Helper
    // ──────────────────────────────────────────────────────

    /**
     * Apakah baris ini adalah entri debit?
     */
    public function isDebit(): bool
    {
        return (float) $this->debit > 0;
    }

    /**
     * Apakah baris ini adalah entri kredit?
     */
    public function isKredit(): bool
    {
        return (float) $this->kredit > 0;
    }

    /**
     * Nilai bersih baris ini sesuai saldo normal COA.
     * Positif = menambah saldo, negatif = mengurangi saldo.
     */
    public function nilaiEfektif(?string $saldoNormal = null): float
    {
        $sn = $saldoNormal ?? ($this->relationLoaded('coa') ? $this->coa->saldo_normal : null);

        if ($sn === 'D') {
            return (float) $this->debit - (float) $this->kredit;
        }
        return (float) $this->kredit - (float) $this->debit;
    }
}
