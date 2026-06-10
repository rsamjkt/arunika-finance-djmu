<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel arunika_akun_bank.
 *
 * Mewakili rekening bank atau akun kas yang dimiliki setiap cabang.
 * Setiap akun bank dipetakan ke satu COA di bagan akun.
 *
 * @property int         $id
 * @property int         $cabang_id
 * @property string      $kode_bank
 * @property string      $nama
 * @property string|null $no_rekening
 * @property int         $coa_id
 * @property float       $saldo
 * @property bool        $aktif
 */
class AkunBank extends Model
{
    /** Nama tabel dengan prefix arunika_ wajib. */
    protected $table = 'arunika_akun_bank';

    /** Kolom yang boleh diisi massal. */
    protected $fillable = [
        'cabang_id',
        'kode_bank',
        'nama',
        'no_rekening',
        'coa_id',
        'saldo',
        'aktif',
    ];

    /** Cast tipe data. */
    protected $casts = [
        'saldo' => 'decimal:2',
        'aktif' => 'boolean',
    ];

    // ──────────────────────────────────────────────────────
    // Relasi
    // ──────────────────────────────────────────────────────

    /**
     * Cabang pemilik akun bank ini.
     */
    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    /**
     * COA yang mewakili akun bank/kas ini di bagan akun.
     */
    public function coa(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_id');
    }

    // ──────────────────────────────────────────────────────
    // Scope Query
    // ──────────────────────────────────────────────────────

    /**
     * Scope: hanya akun bank yang aktif.
     */
    public function scopeAktif(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * Scope: filter berdasarkan cabang.
     */
    public function scopeCabang(\Illuminate\Database\Eloquent\Builder $query, int $cabangId): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('cabang_id', $cabangId);
    }
}
