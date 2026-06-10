<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel arunika_kasir_obat.
 *
 * Detail obat/BMHP yang dipakai dalam satu transaksi kasir harian.
 *
 * @property int    $id
 * @property int    $kasir_id
 * @property int    $barang_id
 * @property string $penjamin   PT|koperasi
 * @property float  $qty
 * @property float  $harga
 * @property float  $jumlah
 * @property float  $hpp
 */
class KasirObat extends Model
{
    protected $table = 'arunika_kasir_obat';

    public $timestamps = false;

    protected $fillable = [
        'kasir_id', 'barang_id', 'penjamin', 'qty', 'harga', 'jumlah', 'hpp',
    ];

    protected $casts = [
        'qty'    => 'decimal:2',
        'harga'  => 'decimal:2',
        'jumlah' => 'decimal:2',
        'hpp'    => 'decimal:2',
    ];

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(KasirHarian::class, 'kasir_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }
}
