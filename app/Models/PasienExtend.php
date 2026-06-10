<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model untuk tabel arunika_pasien_extend.
 *
 * Data tambahan pasien yang tidak tersedia di SIMRS Khanza.
 * Data utama (nama, alamat, dll) dibaca langsung dari khanza.pasien (read-only).
 * Tabel ini hanya untuk informasi keuangan & jadwal tambahan.
 *
 * Referensi ke pasien Khanza via no_rkm_medis (tanpa FK lintas DB).
 *
 * @property int         $id
 * @property string      $no_rkm_medis
 * @property string|null $nama_cache
 * @property string|null $jadwal_hd
 * @property string|null $jaminan_default  BPJS|Swasta|Asuransi
 * @property string|null $catatan
 */
class PasienExtend extends Model
{
    /** Nama tabel dengan prefix arunika_ wajib. */
    protected $table = 'arunika_pasien_extend';

    /** Kolom yang boleh diisi massal. */
    protected $fillable = [
        'no_rkm_medis',
        'nama_cache',
        'jadwal_hd',
        'jaminan_default',
        'catatan',
    ];

    /** Cast tipe data. */
    protected $casts = [];

    // ──────────────────────────────────────────────────────
    // Scope Query
    // ──────────────────────────────────────────────────────

    /**
     * Scope: cari berdasarkan no rekam medis.
     */
    public function scopeRkm(\Illuminate\Database\Eloquent\Builder $query, string $noRkm): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('no_rkm_medis', $noRkm);
    }

    /**
     * Scope: filter berdasarkan jaminan default.
     */
    public function scopeJaminan(\Illuminate\Database\Eloquent\Builder $query, string $jaminan): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('jaminan_default', $jaminan);
    }

    // ──────────────────────────────────────────────────────
    // Helper
    // ──────────────────────────────────────────────────────

    /**
     * Ambil atau buat record extend untuk pasien ini.
     */
    public static function firstOrCreateByRkm(string $noRkm, array $data = []): self
    {
        return static::firstOrCreate(
            ['no_rkm_medis' => $noRkm],
            array_merge(['no_rkm_medis' => $noRkm], $data)
        );
    }
}
