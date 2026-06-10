<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model untuk tabel arunika_cabang.
 *
 * Mewakili cabang/klinik HD PT DJMU. Setiap transaksi keuangan
 * harus memiliki dimensi cabang_id yang menunjuk ke record ini.
 *
 * @property int         $id
 * @property string      $kode
 * @property string      $nama
 * @property string      $tipe           klinik|mitra|gudang_pusat
 * @property bool        $is_cost_center
 * @property string      $sumber_data    khanza|import|manual
 * @property string|null $khanza_connection nama koneksi Laravel ke DB Khanza
 * @property string|null $alamat
 * @property string|null $telp
 * @property bool        $aktif
 */
class Cabang extends Model
{
    /** Nama tabel (prefix arunika_ wajib). */
    protected $table = 'arunika_cabang';

    /** Kolom yang boleh diisi massal. */
    protected $fillable = [
        'kode',
        'nama',
        'tipe',
        'is_cost_center',
        'sumber_data',
        'khanza_connection',
        'alamat',
        'telp',
        'aktif',
    ];

    /** Cast tipe data. */
    protected $casts = [
        'is_cost_center' => 'boolean',
        'aktif'          => 'boolean',
    ];

    // ──────────────────────────────────────────────────────
    // Scope Query
    // ──────────────────────────────────────────────────────

    /**
     * Scope: hanya cabang yang aktif.
     */
    public function scopeAktif(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * Scope: hanya cabang yang menggunakan Khanza.
     */
    public function scopeKhanza(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('sumber_data', 'khanza');
    }

    // ──────────────────────────────────────────────────────
    // Helper
    // ──────────────────────────────────────────────────────

    /**
     * Apakah cabang ini menggunakan SIMRS Khanza?
     */
    public function pakaiKhanza(): bool
    {
        return $this->sumber_data === 'khanza' && ! empty($this->khanza_connection);
    }

    /**
     * Label tipe sumber data untuk tampilan.
     */
    public function labelSumberData(): string
    {
        return match ($this->sumber_data) {
            'khanza' => 'SIMRS Khanza',
            'import' => 'Import Excel/CSV',
            'manual' => 'Input Manual',
            default  => $this->sumber_data,
        };
    }
}
