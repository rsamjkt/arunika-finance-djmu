<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel arunika_sync_log.
 * Log sync Khanza per cabang. Immutable — tidak ada updated_at.
 */
class SyncLog extends Model
{
    protected $table = 'arunika_sync_log';

    public $timestamps = false;

    protected $fillable = [
        'cabang_id', 'khanza_connection', 'jenis',
        'mulai', 'selesai', 'jml_data',
        'status', 'pesan',
    ];

    protected $casts = [
        'mulai'      => 'datetime',
        'selesai'    => 'datetime',
        'created_at' => 'datetime',
    ];

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }
}
