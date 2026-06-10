<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Model untuk tabel arunika_jurnal (header jurnal double-entry).
 *
 * Setiap jurnal memiliki:
 * - Minimal 2 baris detail (arunika_jurnal_detail)
 * - Σdebit = Σkredit (divalidasi oleh JurnalService)
 * - cabang_id sebagai dimensi wajib
 *
 * Posting WAJIB lewat JurnalService::posting() — tidak ada insert langsung.
 * Void/koreksi = JurnalService::void() — jurnal balik, bukan delete.
 *
 * @property int         $id
 * @property string      $no_jurnal
 * @property string      $tgl
 * @property int         $cabang_id
 * @property string      $deskripsi
 * @property string      $tipe        umum|penyesuaian|penutup|pembuka|koreksi
 * @property string      $sumber      manual|otomatis
 * @property string|null $ref_type
 * @property int|null    $ref_id
 * @property string      $status      posted|void
 * @property int|null    $reversal_of
 * @property int|null    $user_id
 * @property int|null    $created_by
 * @property int|null    $updated_by
 */
class Jurnal extends Model
{
    /** Nama tabel dengan prefix arunika_ wajib. */
    protected $table = 'arunika_jurnal';

    /** Kolom yang boleh diisi massal. */
    protected $fillable = [
        'no_jurnal',
        'tgl',
        'cabang_id',
        'deskripsi',
        'tipe',
        'sumber',
        'ref_type',
        'ref_id',
        'status',
        'reversal_of',
        'user_id',
        'created_by',
        'updated_by',
    ];

    /** Cast tipe data. */
    protected $casts = [
        'tgl'    => 'date',
        'ref_id' => 'integer',
    ];

    // ──────────────────────────────────────────────────────
    // Relasi
    // ──────────────────────────────────────────────────────

    /**
     * Baris detail debit/kredit jurnal ini.
     */
    public function details(): HasMany
    {
        return $this->hasMany(JurnalDetail::class, 'jurnal_id');
    }

    /**
     * Cabang terkait transaksi ini.
     */
    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    /**
     * Jurnal asli yang dibalik oleh jurnal ini (bila ini adalah jurnal reversal).
     */
    public function jurnalAsli(): BelongsTo
    {
        return $this->belongsTo(Jurnal::class, 'reversal_of');
    }

    /**
     * Jurnal reversal yang membalik jurnal ini (bila jurnal ini di-void).
     */
    public function reversal(): HasOne
    {
        return $this->hasOne(Jurnal::class, 'reversal_of');
    }

    /**
     * User yang memposting jurnal ini.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // ──────────────────────────────────────────────────────
    // Scope Query
    // ──────────────────────────────────────────────────────

    /**
     * Scope: hanya jurnal yang berstatus posted (bukan void).
     */
    public function scopePosted(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('status', 'posted');
    }

    /**
     * Scope: filter berdasarkan cabang.
     */
    public function scopeCabang(\Illuminate\Database\Eloquent\Builder $query, int $cabangId): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('cabang_id', $cabangId);
    }

    /**
     * Scope: filter berdasarkan periode bulan/tahun.
     */
    public function scopePeriode(\Illuminate\Database\Eloquent\Builder $query, int $tahun, int $bulan): \Illuminate\Database\Eloquent\Builder
    {
        return $query->whereYear('tgl', $tahun)->whereMonth('tgl', $bulan);
    }

    /**
     * Scope: filter berdasarkan tipe jurnal.
     */
    public function scopeTipe(\Illuminate\Database\Eloquent\Builder $query, string $tipe): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('tipe', $tipe);
    }

    /**
     * Scope: filter berdasarkan ref_type dan ref_id (dokumen sumber).
     */
    public function scopeRef(\Illuminate\Database\Eloquent\Builder $query, string $refType, int $refId): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('ref_type', $refType)->where('ref_id', $refId);
    }

    // ──────────────────────────────────────────────────────
    // Helper
    // ──────────────────────────────────────────────────────

    /**
     * Total debit jurnal ini (dari semua baris detail).
     */
    public function totalDebit(): float
    {
        return (float) $this->details()->sum('debit');
    }

    /**
     * Total kredit jurnal ini (dari semua baris detail).
     */
    public function totalKredit(): float
    {
        return (float) $this->details()->sum('kredit');
    }

    /**
     * Apakah jurnal ini sudah di-void?
     */
    public function isVoid(): bool
    {
        return $this->status === 'void';
    }

    /**
     * Apakah jurnal ini adalah jurnal reversal (pembalik jurnal lain)?
     */
    public function isReversal(): bool
    {
        return ! is_null($this->reversal_of);
    }
}
