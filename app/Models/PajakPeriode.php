<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel arunika_pajak_periode.
 * Rekap PPN / PPh per periode bulanan.
 */
class PajakPeriode extends Model
{
    protected $table = 'arunika_pajak_periode';

    protected $fillable = [
        'periode', 'jenis',
        'ppn_masukan', 'ppn_keluaran', 'kurang_lebih_bayar',
        'status', 'jurnal_id', 'tgl_setor',
    ];

    protected $casts = [
        'ppn_masukan'       => 'decimal:2',
        'ppn_keluaran'      => 'decimal:2',
        'kurang_lebih_bayar'=> 'decimal:2',
        'tgl_setor'         => 'date',
    ];

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(Jurnal::class, 'jurnal_id');
    }
}
