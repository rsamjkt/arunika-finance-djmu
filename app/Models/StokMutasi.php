<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel arunika_stok_mutasi.
 *
 * Audit trail lengkap semua pergerakan stok. Tipe mutasi:
 * - masuk     : penerimaan barang dari pembelian (J-20)
 * - keluar    : pengeluaran tanpa tujuan (mis: rusak)
 * - transfer  : transfer antar-cabang (J-24 keluar → J-25 masuk)
 * - pemakaian : dipakai saat tindakan (J-14 HPP)
 * - opname    : penyesuaian stok opname (J-27)
 * - retur     : retur ke vendor (J-23)
 *
 * Status in_transit: stok sudah keluar dari asal, belum masuk ke tujuan.
 * Stok cabang tujuan HANYA bertambah setelah status berubah ke 'diterima'.
 *
 * @property int         $id
 * @property string      $no_mutasi
 * @property int         $barang_id
 * @property int|null    $cabang_asal_id
 * @property int|null    $cabang_tujuan_id
 * @property string      $tipe           masuk|keluar|transfer|pemakaian|opname|retur
 * @property string      $status         tersedia|in_transit|diterima|batal
 * @property float       $qty
 * @property float|null  $qty_diterima
 * @property float       $nilai
 * @property string|null $ref_type
 * @property int|null    $ref_id
 * @property string      $tgl_kirim
 * @property string|null $tgl_terima
 * @property string|null $keterangan
 * @property int|null    $jurnal_id
 * @property int         $user_id
 * @property int         $created_by
 * @property int         $updated_by
 */
class StokMutasi extends Model
{
    /** Nama tabel dengan prefix arunika_ wajib. */
    protected $table = 'arunika_stok_mutasi';

    /** Kolom yang boleh diisi massal. */
    protected $fillable = [
        'no_mutasi',
        'barang_id',
        'cabang_asal_id',
        'cabang_tujuan_id',
        'tipe',
        'status',
        'qty',
        'qty_diterima',
        'nilai',
        'ref_type',
        'ref_id',
        'tgl_kirim',
        'tgl_terima',
        'keterangan',
        'jurnal_id',
        'user_id',
        'created_by',
        'updated_by',
    ];

    /** Cast tipe data. */
    protected $casts = [
        'qty'          => 'decimal:2',
        'qty_diterima' => 'decimal:2',
        'nilai'        => 'decimal:2',
        'tgl_kirim'    => 'date',
        'tgl_terima'   => 'date',
    ];

    // ──────────────────────────────────────────────────────
    // Relasi
    // ──────────────────────────────────────────────────────

    /**
     * Barang yang dimutasi.
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    /**
     * Cabang asal pengiriman (NULL untuk masuk dari pembelian).
     */
    public function cabangAsal(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_asal_id');
    }

    /**
     * Cabang tujuan penerimaan (NULL untuk keluar/pemakaian).
     */
    public function cabangTujuan(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_tujuan_id');
    }

    /**
     * Jurnal akuntansi yang terkait dengan mutasi ini.
     */
    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(Jurnal::class, 'jurnal_id');
    }

    // ──────────────────────────────────────────────────────
    // Scope Query
    // ──────────────────────────────────────────────────────

    /**
     * Scope: mutasi yang sedang in_transit (menunggu penerimaan di tujuan).
     */
    public function scopeInTransit(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('status', 'in_transit');
    }

    /**
     * Scope: filter berdasarkan cabang asal.
     */
    public function scopeAsalCabang(\Illuminate\Database\Eloquent\Builder $query, int $cabangId): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('cabang_asal_id', $cabangId);
    }

    /**
     * Scope: filter berdasarkan cabang tujuan.
     */
    public function scopeTujuanCabang(\Illuminate\Database\Eloquent\Builder $query, int $cabangId): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('cabang_tujuan_id', $cabangId);
    }

    // ──────────────────────────────────────────────────────
    // Helper
    // ──────────────────────────────────────────────────────

    /**
     * Label tipe mutasi untuk tampilan UI.
     */
    public function labelTipe(): string
    {
        return match ($this->tipe) {
            'masuk'     => 'Masuk (Pembelian)',
            'keluar'    => 'Keluar',
            'transfer'  => 'Transfer',
            'pemakaian' => 'Pemakaian',
            'opname'    => 'Opname',
            'retur'     => 'Retur',
            default     => ucfirst($this->tipe),
        };
    }

    /**
     * Label status mutasi untuk tampilan UI.
     */
    public function labelStatus(): string
    {
        return match ($this->status) {
            'tersedia'   => 'Tersedia',
            'in_transit' => 'Dalam Perjalanan',
            'diterima'   => 'Diterima',
            'batal'      => 'Batal',
            default      => ucfirst($this->status),
        };
    }

    /**
     * CSS badge class untuk status.
     */
    public function badgeStatus(): string
    {
        return match ($this->status) {
            'tersedia'   => 'success',
            'in_transit' => 'warning',
            'diterima'   => 'info',
            'batal'      => 'danger',
            default      => 'secondary',
        };
    }
}
