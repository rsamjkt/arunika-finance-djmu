<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model untuk tabel arunika_piutang_pasien.
 *
 * Piutang dari pasien (ar_bulan_ini) yang belum dibayar pada saat transaksi kasir.
 * Dilunasi pada kunjungan berikutnya melalui kolom ar_bayar di kasir_harian.
 *
 * @property int    $id
 * @property string $pasien_ref
 * @property string $nama_pasien
 * @property int    $cabang_id
 * @property string $periode      YYYY-MM
 * @property float  $jumlah
 * @property float  $sisa
 * @property string $status       belum|sebagian|lunas
 * @property int|null $kasir_id
 */
class PiutangPasien extends Model
{
    protected $table = 'arunika_piutang_pasien';

    protected $fillable = [
        'pasien_ref', 'nama_pasien', 'cabang_id', 'periode',
        'jumlah', 'sisa', 'status', 'kasir_id',
    ];

    protected $casts = [
        'jumlah' => 'decimal:2',
        'sisa'   => 'decimal:2',
    ];

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(KasirHarian::class, 'kasir_id');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(PembayaranPiutang::class, 'piutang_id');
    }

    public function scopeBelumLunas($query)
    {
        return $query->whereIn('status', ['belum', 'sebagian']);
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            'belum'    => 'Belum Lunas',
            'sebagian' => 'Sebagian',
            'lunas'    => 'Lunas',
            default    => $this->status,
        };
    }
}
