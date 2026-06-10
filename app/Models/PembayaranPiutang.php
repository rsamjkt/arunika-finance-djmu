<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel arunika_pembayaran_piutang.
 *
 * @property int         $id
 * @property int         $piutang_id
 * @property int         $akun_bank_id
 * @property string      $tgl
 * @property float       $jumlah
 * @property string|null $no_referensi
 * @property int|null    $jurnal_id
 */
class PembayaranPiutang extends Model
{
    protected $table = 'arunika_pembayaran_piutang';

    protected $fillable = [
        'piutang_id', 'akun_bank_id', 'tgl', 'jumlah',
        'no_referensi', 'jurnal_id', 'user_id', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'tgl'    => 'date',
        'jumlah' => 'decimal:2',
    ];

    public function piutang(): BelongsTo
    {
        return $this->belongsTo(PiutangPasien::class, 'piutang_id');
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
