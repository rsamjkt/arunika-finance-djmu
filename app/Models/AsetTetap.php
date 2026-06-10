<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model untuk tabel arunika_aset_tetap.
 *
 * Kolom `penyusutan_per_bulan` adalah GENERATED STORED column di MariaDB:
 * = (harga_perolehan - nilai_residu) / umur_ekonomis_bulan
 *
 * @property int         $id
 * @property string      $kode
 * @property string      $nama
 * @property string      $kategori   Tanah|Bangunan|MesinHD|InstalasiRO|PeralatanMedis|PeralatanKantor|Kendaraan
 * @property int         $cabang_id
 * @property string      $tgl_perolehan
 * @property float       $harga_perolehan
 * @property float       $nilai_residu
 * @property int         $umur_ekonomis_bulan
 * @property string      $metode             garis_lurus
 * @property int         $coa_aset_id
 * @property int         $coa_akum_penyusutan_id
 * @property int         $coa_beban_penyusutan_id
 * @property string      $status             aktif|dilepas
 * @property int|null    $jurnal_perolehan_id
 * @property float       $penyusutan_per_bulan  [GENERATED STORED]
 */
class AsetTetap extends Model
{
    protected $table = 'arunika_aset_tetap';

    protected $fillable = [
        'kode', 'nama', 'kategori', 'cabang_id',
        'tgl_perolehan', 'harga_perolehan', 'nilai_residu',
        'umur_ekonomis_bulan', 'metode',
        'coa_aset_id', 'coa_akum_penyusutan_id', 'coa_beban_penyusutan_id',
        'status', 'jurnal_perolehan_id',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'tgl_perolehan'      => 'date',
        'harga_perolehan'    => 'decimal:2',
        'nilai_residu'       => 'decimal:2',
        'penyusutan_per_bulan' => 'decimal:2',
    ];

    // ── Relasi ─────────────────────────────────────────────────────────────

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    public function coaAset(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_aset_id');
    }

    public function coaAkumPenyusutan(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_akum_penyusutan_id');
    }

    public function coaBebanPenyusutan(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_beban_penyusutan_id');
    }

    public function jurnalPerolehan(): BelongsTo
    {
        return $this->belongsTo(Jurnal::class, 'jurnal_perolehan_id');
    }

    public function penyusutanLogs(): HasMany
    {
        return $this->hasMany(PenyusutanLog::class, 'aset_id');
    }

    // ── Helper ─────────────────────────────────────────────────────────────

    /** Hitung nilai buku saat ini = harga_perolehan - total akumulasi penyusutan. */
    public function nilaiBukuSaatIni(): float
    {
        $akumulasi = (float) $this->penyusutanLogs()->sum('nilai_penyusutan');

        return (float) $this->harga_perolehan - $akumulasi;
    }

    /** Jumlah bulan penyusutan yang sudah dicatat. */
    public function jumlahBulanTersusut(): int
    {
        return $this->penyusutanLogs()->count();
    }

    /** Label kategori yang lebih manusiawi. */
    public function labelKategori(): string
    {
        return match ($this->kategori) {
            'Tanah'            => 'Tanah',
            'Bangunan'         => 'Bangunan',
            'MesinHD'          => 'Mesin Hemodialisa',
            'InstalasiRO'      => 'Instalasi RO / Water Treatment',
            'PeralatanMedis'   => 'Peralatan Medis',
            'PeralatanKantor'  => 'Peralatan Kantor',
            'Kendaraan'        => 'Kendaraan',
            default            => $this->kategori,
        };
    }

    // ── Scope ──────────────────────────────────────────────────────────────

    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }
}
