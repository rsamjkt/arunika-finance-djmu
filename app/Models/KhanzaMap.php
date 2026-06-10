<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel arunika_khanza_map.
 *
 * Memetakan kode lokal ↔ kode Khanza per cabang.
 * Karena 3 DB Khanza terpisah, mapping WAJIB per cabang.
 */
class KhanzaMap extends Model
{
    protected $table = 'arunika_khanza_map';

    protected $fillable = [
        'cabang_id', 'entitas', 'kode_lokal', 'kode_khanza', 'catatan',
    ];

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }
}
