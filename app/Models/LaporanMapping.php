<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model untuk tabel arunika_laporan_mapping.
 * Konfigurasi dinamis mapping COA ke baris laporan keuangan.
 */
class LaporanMapping extends Model
{
    protected $table = 'arunika_laporan_mapping';

    public $timestamps = false;

    protected $fillable = [
        'laporan', 'bagian', 'urutan', 'label',
        'coa_prefix', 'coa_id',
        'sisi', 'operasi',
    ];
}
