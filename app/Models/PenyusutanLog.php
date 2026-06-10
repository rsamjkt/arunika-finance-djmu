<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel arunika_penyusutan_log.
 *
 * Setiap record = satu periode penyusutan satu aset.
 * Unique constraint (aset_id, periode_bulan, periode_tahun) menjamin idempoten.
 */
class PenyusutanLog extends Model
{
    protected $table = 'arunika_penyusutan_log';

    protected $fillable = [
        'aset_id', 'periode_bulan', 'periode_tahun',
        'nilai_penyusutan', 'akumulasi', 'nilai_buku',
        'jurnal_id', 'user_id',
    ];

    protected $casts = [
        'nilai_penyusutan' => 'decimal:2',
        'akumulasi'        => 'decimal:2',
        'nilai_buku'       => 'decimal:2',
    ];

    public function aset(): BelongsTo
    {
        return $this->belongsTo(AsetTetap::class, 'aset_id');
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(Jurnal::class, 'jurnal_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
