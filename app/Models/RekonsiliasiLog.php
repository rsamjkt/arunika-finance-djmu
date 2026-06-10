<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel arunika_rekonsiliasi_log.
 * Log immutable — tidak ada updated_at.
 */
class RekonsiliasiLog extends Model
{
    protected $table = 'arunika_rekonsiliasi_log';

    public $timestamps = false;   // hanya created_at (immutable log)

    protected $fillable = [
        'jenis', 'periode', 'cabang_id',
        'nilai_app', 'nilai_khanza', 'selisih',
        'status', 'catatan', 'user_id',
    ];

    protected $casts = [
        'nilai_app'    => 'decimal:2',
        'nilai_khanza' => 'decimal:2',
        'selisih'      => 'decimal:2',
        'created_at'   => 'datetime',
    ];

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
