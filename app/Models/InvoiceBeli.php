<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Model untuk tabel arunika_invoice_beli.
 *
 * @property int         $id
 * @property string      $no_invoice
 * @property string|null $no_faktur_pajak
 * @property int|null    $po_id
 * @property int         $vendor_id
 * @property string      $tgl
 * @property string      $jatuh_tempo
 * @property float       $dpp
 * @property float       $ppn
 * @property float       $total
 * @property string      $status   open|partial|lunas|batal
 * @property int|null    $jurnal_id
 */
class InvoiceBeli extends Model
{
    protected $table = 'arunika_invoice_beli';

    protected $fillable = [
        'no_invoice', 'no_faktur_pajak', 'po_id', 'vendor_id',
        'tgl', 'jatuh_tempo', 'dpp', 'ppn', 'total', 'status',
        'jurnal_id', 'user_id', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'tgl'         => 'date',
        'jatuh_tempo' => 'date',
        'dpp'         => 'decimal:2',
        'ppn'         => 'decimal:2',
        'total'       => 'decimal:2',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function po(): BelongsTo
    {
        return $this->belongsTo(Po::class, 'po_id');
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(Jurnal::class, 'jurnal_id');
    }

    public function hutang(): HasOne
    {
        return $this->hasOne(Hutang::class, 'invoice_id');
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            'open'    => 'Belum Lunas',
            'partial' => 'Sebagian',
            'lunas'   => 'Lunas',
            'batal'   => 'Dibatalkan',
            default   => $this->status,
        };
    }

    public function isJatuhTempo(): bool
    {
        return $this->status !== 'lunas' && $this->jatuh_tempo->isPast();
    }
}
