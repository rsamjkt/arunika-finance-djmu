<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Model untuk tabel arunika_penerimaan (Goods Receipt).
 *
 * @property int         $id
 * @property string      $no_gr
 * @property int         $po_id
 * @property int         $cabang_id
 * @property string      $tgl
 * @property string      $status   draft|final
 * @property int|null    $jurnal_id
 * @property int|null    $user_id
 */
class Penerimaan extends Model
{
    protected $table = 'arunika_penerimaan';

    protected $fillable = [
        'no_gr', 'po_id', 'cabang_id', 'tgl', 'status',
        'jurnal_id', 'user_id', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'tgl' => 'date',
    ];

    public function po(): BelongsTo
    {
        return $this->belongsTo(Po::class, 'po_id');
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(PenerimaanDetail::class, 'penerimaan_id');
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(Jurnal::class, 'jurnal_id');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(InvoiceBeli::class, 'po_id', 'po_id');
    }
}
