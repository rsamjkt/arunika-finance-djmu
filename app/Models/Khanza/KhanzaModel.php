<?php

namespace App\Models\Khanza;

use Illuminate\Database\Eloquent\Model;

/**
 * Base class untuk semua model yang membaca dari database SIMRS Khanza.
 *
 * Aturan WAJIB:
 * - Koneksi Khanza hanya boleh di-SELECT (READ-ONLY).
 * - Tidak ada penulisan data ke database Khanza.
 * - Koneksi dipilih secara dinamis per cabang menggunakan ::on($cabang->khanza_connection).
 *
 * Cara pakai:
 *   KhanzaPasien::on($cabang->khanza_connection)->where('no_rkm_medis', $rm)->first();
 *   DB::connection($cabang->khanza_connection)->table('reg_periksa')->where(...)->get();
 */
abstract class KhanzaModel extends Model
{
    /**
     * Khanza tidak menggunakan timestamp Laravel (created_at/updated_at).
     * Kolom timestamp Khanza berbeda nama dan format.
     */
    public $timestamps = false;

    /**
     * Daftarkan event guard saat model di-boot.
     * Semua operasi tulis akan melempar LogicException.
     */
    protected static function booted(): void
    {
        // Fungsi pemblokir — dipakai untuk semua event tulis
        $blokTulis = function (): never {
            throw new \LogicException(
                'Database Khanza bersifat READ-ONLY. ' .
                'Tidak diizinkan menulis, mengubah, atau menghapus data Khanza. ' .
                'Gunakan koneksi "mysql" (database finance) untuk operasi tulis.'
            );
        };

        // Blokir semua event yang menyebabkan penulisan ke database
        static::creating($blokTulis);
        static::updating($blokTulis);
        static::deleting($blokTulis);
        static::saving($blokTulis);
    }
}
