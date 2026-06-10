<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel arunika_import_staging.
 * Setiap baris = satu baris data dari file Excel setelah parsing.
 */
class ImportStaging extends Model
{
    protected $table = 'arunika_import_staging';

    public $timestamps = false;

    protected $fillable = [
        'batch_id', 'baris_ke', 'payload',
        'status', 'pesan_error',
    ];

    protected $casts = [
        'payload'    => 'array',
        'created_at' => 'datetime',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'batch_id');
    }
}
