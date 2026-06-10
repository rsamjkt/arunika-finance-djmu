<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel arunika_pembayaran_hutang.
 *
 * @property int         $id
 * @property string      $no_bayar
 * @property int         $hutang_id
 * @property int         $akun_bank_id
 * @property string      $tgl
 * @property float       $jumlah
 * @property float       $pph23
 * @property string|null $no_referensi
 * @property int|null    $jurnal_id
 */
class PembayaranHutang extends Model
{
    protected $table = 'arunika_pembayaran_hutang';

    protected $fillable = [
        'no_bayar', 'hutang_id', 'akun_bank_id', 'tgl',
        'jumlah', 'pph23', 'no_referensi', 'jurnal_id',
        'user_id', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'tgl'    => 'date',
        'jumlah' => 'decimal:2',
        'pph23'  => 'decimal:2',
    ];

    public function hutang(): BelongsTo
    {
        return $this->belongsTo(Hutang::class, 'hutang_id');
    }

    public function akunBank(): BelongsTo
    {
        return $this->belongsTo(AkunBank::class, 'akun_bank_id');
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(Jurnal::class, 'jurnal_id');
    }
}
