<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel arunika_tarif.
 *
 * Mewakili tarif tindakan HD per jenis jaminan, bisa spesifik per cabang
 * atau berlaku untuk semua cabang (cabang_id = NULL).
 *
 * @property int         $id
 * @property string      $jenis         Tindakan|Lab|Lainnya
 * @property string      $jaminan       BPJS|Swasta|Asuransi
 * @property string      $kode
 * @property string      $nama
 * @property float       $tarif
 * @property int|null    $cabang_id
 * @property int         $coa_pendapatan_id
 * @property string      $berlaku_mulai
 * @property bool        $aktif
 */
class Tarif extends Model
{
    /** Nama tabel dengan prefix arunika_ wajib. */
    protected $table = 'arunika_tarif';

    /** Kolom yang boleh diisi massal. */
    protected $fillable = [
        'jenis',
        'jaminan',
        'kode',
        'nama',
        'tarif',
        'cabang_id',
        'coa_pendapatan_id',
        'berlaku_mulai',
        'aktif',
    ];

    /** Cast tipe data. */
    protected $casts = [
        'tarif'         => 'decimal:2',
        'berlaku_mulai' => 'date',
        'aktif'         => 'boolean',
    ];

    // ──────────────────────────────────────────────────────
    // Relasi
    // ──────────────────────────────────────────────────────

    /**
     * Cabang khusus tarif ini; NULL berarti berlaku semua cabang.
     */
    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    /**
     * COA pendapatan yang dikreditkan saat tindakan ini dilakukan.
     */
    public function coaPendapatan(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_pendapatan_id');
    }

    // ──────────────────────────────────────────────────────
    // Scope Query
    // ──────────────────────────────────────────────────────

    /**
     * Scope: hanya tarif yang aktif.
     */
    public function scopeAktif(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * Scope: tarif yang berlaku untuk cabang tertentu atau semua cabang.
     */
    public function scopeUntukCabang(\Illuminate\Database\Eloquent\Builder $query, int $cabangId): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where(function ($q) use ($cabangId) {
            $q->where('cabang_id', $cabangId)
              ->orWhereNull('cabang_id');
        });
    }

    /**
     * Scope: filter berdasarkan jaminan.
     */
    public function scopeJaminan(\Illuminate\Database\Eloquent\Builder $query, string $jaminan): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('jaminan', $jaminan);
    }

    // ──────────────────────────────────────────────────────
    // Helper
    // ──────────────────────────────────────────────────────

    /**
     * Ambil tarif aktif terkini untuk jaminan dan cabang tertentu.
     * Prioritas: tarif spesifik cabang > tarif semua cabang.
     */
    public static function tarifAktif(string $jaminan, int $cabangId, string $jenis = 'Tindakan'): ?self
    {
        return static::aktif()
            ->where('jenis', $jenis)
            ->where('jaminan', $jaminan)
            ->untukCabang($cabangId)
            ->where('berlaku_mulai', '<=', now()->toDateString())
            ->orderByDesc('cabang_id')    // spesifik cabang didahulukan (NOT NULL > NULL)
            ->orderByDesc('berlaku_mulai')
            ->first();
    }
}
