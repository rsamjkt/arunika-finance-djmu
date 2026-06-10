<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel arunika_penerimaan_detail.
 *
 * @property int   $id
 * @property int   $penerimaan_id
 * @property int   $po_detail_id
 * @property int   $barang_id
 * @property float $qty
 * @property float $nilai
 */
class PenerimaanDetail extends Model
{
    protected $table = 'arunika_penerimaan_detail';

    public $timestamps = false;

    protected $fillable = [
        'penerimaan_id', 'po_detail_id', 'barang_id', 'qty', 'nilai',
    ];

    protected $casts = [
        'qty'   => 'decimal:2',
        'nilai' => 'decimal:2',
    ];

    public function penerimaan(): BelongsTo
    {
        return $this->belongsTo(Penerimaan::class, 'penerimaan_id');
    }

    public function poDetail(): BelongsTo
    {
        return $this->belongsTo(PoDetail::class, 'po_detail_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }
}
