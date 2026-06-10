<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model untuk tabel arunika_coa (Chart of Accounts / Bagan Akun).
 *
 * Mendukung hierarki akun via self-referential parent_id.
 * Kode 4 digit, mis: 1000=ASET, 11xx=ASET LANCAR, 1101=Kas Besar.
 *
 * Prinsip akuntansi double-entry:
 * - Saldo normal Debit : Aset, Beban, HPP
 * - Saldo normal Kredit: Kewajiban, Modal, Pendapatan
 *
 * @property int         $id
 * @property string      $kode_akun
 * @property string      $nama_akun
 * @property string      $tipe          Aset|Kewajiban|Modal|Pendapatan|HPP|Beban|NonOperasional
 * @property int|null    $parent_id
 * @property int         $level
 * @property string      $saldo_normal  D|K
 * @property bool        $is_kontra
 * @property bool        $aktif
 */
class Coa extends Model
{
    /** Nama tabel (prefix arunika_ wajib). */
    protected $table = 'arunika_coa';

    /** Kolom yang boleh diisi massal. */
    protected $fillable = [
        'kode_akun',
        'nama_akun',
        'tipe',
        'parent_id',
        'level',
        'saldo_normal',
        'is_kontra',
        'aktif',
    ];

    /** Cast tipe data. */
    protected $casts = [
        'is_kontra' => 'boolean',
        'aktif'     => 'boolean',
        'level'     => 'integer',
    ];

    // ──────────────────────────────────────────────────────
    // Relasi Hierarki
    // ──────────────────────────────────────────────────────

    /**
     * Akun induk (parent) dalam hierarki COA.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'parent_id');
    }

    /**
     * Akun anak (children) dalam hierarki COA.
     */
    public function children(): HasMany
    {
        return $this->hasMany(Coa::class, 'parent_id');
    }

    // ──────────────────────────────────────────────────────
    // Scope Query
    // ──────────────────────────────────────────────────────

    /**
     * Scope: hanya akun yang aktif.
     */
    public function scopeAktif(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * Scope: hanya akun detail (bukan grup/header).
     */
    public function scopeDetail(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('level', '>=', 3);
    }

    /**
     * Scope: filter berdasarkan tipe akun.
     */
    public function scopeTipe(\Illuminate\Database\Eloquent\Builder $query, string $tipe): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('tipe', $tipe);
    }

    // ──────────────────────────────────────────────────────
    // Helper
    // ──────────────────────────────────────────────────────

    /**
     * Label lengkap: "1101 - Kas Besar".
     */
    public function labelLengkap(): string
    {
        return "{$this->kode_akun} - {$this->nama_akun}";
    }

    /**
     * Apakah akun ini memiliki saldo normal Debit?
     */
    public function isDebit(): bool
    {
        return $this->saldo_normal === 'D';
    }

    /**
     * Apakah akun ini memiliki saldo normal Kredit?
     */
    public function isKredit(): bool
    {
        return $this->saldo_normal === 'K';
    }
}
