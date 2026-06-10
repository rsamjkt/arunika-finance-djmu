<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel arunika_closing_periode.
 *
 * Menyimpan status buka/tutup periode akuntansi per bulan per tahun.
 * JurnalService wajib mengecek tabel ini sebelum menerima posting baru.
 * Periode Closed hanya bisa menerima jurnal tipe 'penutup' atau 'pembuka'.
 *
 * @property int         $id
 * @property int         $tahun
 * @property int         $bulan
 * @property string      $status    Open|Closed
 * @property \Carbon\Carbon|null $ditutup_pada
 * @property int|null    $ditutup_oleh
 */
class ClosingPeriode extends Model
{
    /** Nama tabel dengan prefix arunika_ wajib. */
    protected $table = 'arunika_closing_periode';

    /** Kolom yang boleh diisi massal. */
    protected $fillable = [
        'tahun',
        'bulan',
        'status',
        'ditutup_pada',
        'ditutup_oleh',
    ];

    /** Cast tipe data. */
    protected $casts = [
        'tahun'        => 'integer',
        'bulan'        => 'integer',
        'ditutup_pada' => 'datetime',
    ];

    // ──────────────────────────────────────────────────────
    // Relasi
    // ──────────────────────────────────────────────────────

    /**
     * User yang menutup periode ini.
     */
    public function ditutupOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditutup_oleh');
    }

    // ──────────────────────────────────────────────────────
    // Helper Static
    // ──────────────────────────────────────────────────────

    /**
     * Cek apakah periode untuk tanggal tertentu sudah ditutup.
     *
     * @param  string  $tgl  Format YYYY-MM-DD
     */
    public static function isClosed(string $tgl): bool
    {
        $tahun = (int) date('Y', strtotime($tgl));
        $bulan = (int) date('n', strtotime($tgl));

        $periode = static::where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->first();

        return $periode && $periode->status === 'Closed';
    }

    /**
     * Ambil atau buat record periode untuk tahun/bulan tertentu.
     *
     * @param  string  $tgl  Format YYYY-MM-DD
     */
    public static function periodeUntuk(string $tgl): self
    {
        $tahun = (int) date('Y', strtotime($tgl));
        $bulan = (int) date('n', strtotime($tgl));

        return static::firstOrCreate(
            ['tahun' => $tahun, 'bulan' => $bulan],
            ['status' => 'Open']
        );
    }

    /**
     * Label periode: mis "Juni 2026".
     */
    public function labelPeriode(): string
    {
        $namaBulan = [
            1  => 'Januari',   2  => 'Februari', 3  => 'Maret',
            4  => 'April',     5  => 'Mei',       6  => 'Juni',
            7  => 'Juli',      8  => 'Agustus',   9  => 'September',
            10 => 'Oktober',   11 => 'November',  12 => 'Desember',
        ];

        return ($namaBulan[$this->bulan] ?? $this->bulan) . ' ' . $this->tahun;
    }
}
