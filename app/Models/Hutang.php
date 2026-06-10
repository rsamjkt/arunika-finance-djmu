<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model untuk tabel arunika_hutang.
 *
 * @property int    $id
 * @property int    $invoice_id
 * @property int    $vendor_id
 * @property float  $jumlah
 * @property float  $sisa
 * @property string $jatuh_tempo
 * @property string $status   belum|sebagian|lunas
 * @property string $sumber   Pembelian|Manual
 */
class Hutang extends Model
{
    protected $table = 'arunika_hutang';

    protected $fillable = [
        'invoice_id', 'vendor_id', 'jumlah', 'sisa',
        'jatuh_tempo', 'status', 'sumber',
    ];

    protected $casts = [
        'jatuh_tempo' => 'date',
        'jumlah'      => 'decimal:2',
        'sisa'        => 'decimal:2',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(InvoiceBeli::class, 'invoice_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(PembayaranHutang::class, 'hutang_id');
    }

    public function scopeBelumLunas($query)
    {
        return $query->whereIn('status', ['belum', 'sebagian']);
    }

    /**
     * Aging bucket hutang: 0-30, 31-60, 61-90, >90 hari.
     */
    public function agingBucket(): string
    {
        $hari = now()->diffInDays($this->jatuh_tempo, false) * -1;
        if ($hari <= 0)  return 'belum_jatuh';
        if ($hari <= 30)  return '0-30';
        if ($hari <= 60)  return '31-60';
        if ($hari <= 90)  return '61-90';
        return '>90';
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            'belum'    => 'Belum Dibayar',
            'sebagian' => 'Sebagian',
            'lunas'    => 'Lunas',
            default    => $this->status,
        };
    }
}
