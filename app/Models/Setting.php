<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model untuk tabel arunika_setting.
 *
 * Key-value store untuk parameter sistem aplikasi DJMU Finance.
 * Nilai disimpan sebagai teks (bisa berupa JSON untuk data kompleks).
 *
 * Contoh parameter:
 * - ppn_persen         = 11
 * - pph23_persen       = 2
 * - batas_approval_po  = 5000000
 * - metode_hpp         = moving_average
 *
 * @property int         $id
 * @property string      $key
 * @property string|null $value
 * @property string      $grup
 * @property string|null $keterangan
 */
class Setting extends Model
{
    /** Nama tabel (prefix arunika_ wajib). */
    protected $table = 'arunika_setting';

    /** Kolom yang boleh diisi massal. */
    protected $fillable = [
        'key',
        'value',
        'grup',
        'keterangan',
    ];

    // ──────────────────────────────────────────────────────
    // Scope Query
    // ──────────────────────────────────────────────────────

    /**
     * Scope: filter berdasarkan grup setting.
     */
    public function scopeGrup(\Illuminate\Database\Eloquent\Builder $query, string $grup): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('grup', $grup);
    }

    // ──────────────────────────────────────────────────────
    // Static Helper
    // ──────────────────────────────────────────────────────

    /**
     * Ambil nilai setting berdasarkan key.
     * Gunakan cache untuk mengurangi query berulang.
     *
     * @param  mixed  $default Nilai default jika key tidak ditemukan
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    /**
     * Simpan atau update nilai setting.
     */
    public static function setValue(string $key, mixed $value, string $grup = 'umum'): static
    {
        return static::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'grup' => $grup]
        );
    }
}
