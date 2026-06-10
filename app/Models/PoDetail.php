<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel arunika_po_detail.
 *
 * @property int    $id
 * @property int    $po_id
 * @property int    $barang_id
 * @property float  $qty
 * @property string $satuan
 * @property float  $harga
 * @property float  $diskon
 * @property float  $subtotal
 * @property float  $ppn
 * @property float  $qty_diterima
 */
class PoDetail extends Model
{
    protected $table = 'arunika_po_detail';

    public $timestamps = false;

    protected $fillable = [
        'po_id', 'barang_id', 'qty', 'satuan', 'harga',
        'diskon', 'subtotal', 'ppn', 'qty_diterima',
    ];

    protected $casts = [
        'qty'          => 'decimal:2',
        'harga'        => 'decimal:2',
        'diskon'       => 'decimal:2',
        'subtotal'     => 'decimal:2',
        'ppn'          => 'decimal:2',
        'qty_diterima' => 'decimal:2',
    ];

    public function po(): BelongsTo
    {
        return $this->belongsTo(Po::class, 'po_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    /**
     * Sisa qty yang belum diterima.
     */
    public function qtySisa(): float
    {
        return max(0, (float) $this->qty - (float) $this->qty_diterima);
    }
}
