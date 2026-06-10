<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model untuk tabel arunika_import_batch.
 * Satu batch = satu file Excel yang diupload untuk satu cabang + jenis + periode.
 */
class ImportBatch extends Model
{
    protected $table = 'arunika_import_batch';

    protected $fillable = [
        'no_batch', 'cabang_id', 'jenis', 'periode',
        'nama_file', 'file_hash',
        'jml_baris', 'jml_valid', 'jml_gagal',
        'status', 'diposting_at', 'user_id',
    ];

    protected $casts = [
        'diposting_at' => 'datetime',
    ];

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    public function stagings(): HasMany
    {
        return $this->hasMany(ImportStaging::class, 'batch_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Generate nomor batch: IMP-YYYYMM-NNNN */
    public static function generateNoBatch(string $periode): string
    {
        $periodeKey = str_replace('-', '', $periode);   // 202606
        $terakhir = static::where('no_batch', 'like', "IMP-{$periodeKey}-%")
            ->lockForUpdate()
            ->orderByDesc('no_batch')
            ->value('no_batch');

        $urut = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return sprintf('IMP-%s-%04d', $periodeKey, $urut);
    }
}
