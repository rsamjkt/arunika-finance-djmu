<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel arunika_stok.
 *
 * Menyimpan saldo stok barang per lokasi/cabang.
 * Satu record per kombinasi (barang_id, cabang_id).
 * Nilai rata-rata dihitung dengan moving average oleh StokService.
 *
 * @property int    $id
 * @property int    $barang_id
 * @property int    $cabang_id
 * @property float  $qty           Kuantitas stok saat ini
 * @property float  $nilai_rata2   Harga pokok rata-rata per unit (moving average)
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class Stok extends Model
{
    /** Nama tabel dengan prefix arunika_ wajib. */
    protected $table = 'arunika_stok';

    /** Kolom yang boleh diisi massal. */
    protected $fillable = [
        'barang_id',
        'cabang_id',
        'qty',
        'nilai_rata2',
    ];

    /** Cast tipe data. */
    protected $casts = [
        'qty'        => 'decimal:2',
        'nilai_rata2' => 'decimal:2',
    ];

    // ──────────────────────────────────────────────────────
    // Relasi
    // ──────────────────────────────────────────────────────

    /**
     * Barang yang dimiliki saldo stok ini.
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    /**
     * Cabang/lokasi tempat stok berada.
     */
    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    // ──────────────────────────────────────────────────────
    // Helper
    // ──────────────────────────────────────────────────────

    /**
     * Hitung total nilai stok (qty × nilai_rata2).
     */
    public function nilaiTotal(): float
    {
        return (float) $this->qty * (float) $this->nilai_rata2;
    }

    /**
     * Apakah stok di bawah minimum stok barang?
     */
    public function butuhReorder(): bool
    {
        return $this->barang && (float) $this->qty <= (float) $this->barang->min_stok;
    }
}
