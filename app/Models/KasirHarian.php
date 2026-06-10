<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Model untuk tabel arunika_kasir_harian.
 *
 * Header transaksi kasir harian klinik HD per pasien per kunjungan.
 * Setiap transaksi memiliki detail obat (arunika_kasir_obat) dan
 * satu jurnal majemuk yang diposting secara atomik.
 *
 * @property int         $id
 * @property string      $no_transaksi
 * @property int         $cabang_id
 * @property string      $tgl
 * @property string      $shift         P|S|M
 * @property int         $petugas_id
 * @property string|null $pasien_ref
 * @property string      $nama_pasien
 * @property string|null $jadwal_hd
 * @property string      $jaminan       BPJS|Swasta|Asuransi
 * @property float       $tarif
 * @property float       $total_obat
 * @property float       $total_tagihan
 * @property float       $cash
 * @property float       $transfer
 * @property float       $ar_bayar
 * @property float       $ar_bulan_ini
 * @property string|null $keterangan
 * @property string|null $no_rawat
 * @property int|null    $jurnal_id
 * @property string      $status        final|void
 */
class KasirHarian extends Model
{
    protected $table = 'arunika_kasir_harian';

    protected $fillable = [
        'no_transaksi', 'cabang_id', 'tgl', 'shift', 'petugas_id',
        'pasien_ref', 'nama_pasien', 'jadwal_hd', 'jaminan',
        'tarif', 'total_obat', 'total_tagihan',
        'cash', 'transfer', 'ar_bayar', 'ar_bulan_ini',
        'keterangan', 'no_rawat', 'jurnal_id', 'status',
        'user_id', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'tgl'           => 'date',
        'tarif'         => 'decimal:2',
        'total_obat'    => 'decimal:2',
        'total_tagihan' => 'decimal:2',
        'cash'          => 'decimal:2',
        'transfer'      => 'decimal:2',
        'ar_bayar'      => 'decimal:2',
        'ar_bulan_ini'  => 'decimal:2',
    ];

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(Jurnal::class, 'jurnal_id');
    }

    public function obat(): HasMany
    {
        return $this->hasMany(KasirObat::class, 'kasir_id');
    }

    public function piutang(): HasOne
    {
        return $this->hasOne(PiutangPasien::class, 'kasir_id');
    }

    public function isVoid(): bool
    {
        return $this->status === 'void';
    }

    public function labelShift(): string
    {
        return match ($this->shift) {
            'P' => 'Pagi',
            'S' => 'Sore',
            'M' => 'Malam',
            default => $this->shift,
        };
    }

    public function labelJaminan(): string
    {
        return match ($this->jaminan) {
            'BPJS'     => 'BPJS Kesehatan',
            'Swasta'   => 'Umum/Swasta',
            'Asuransi' => 'Asuransi',
            default    => $this->jaminan,
        };
    }
}
