<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

/**
 * AppServiceProvider — konfigurasi dasar aplikasi DJMU Finance.
 *
 * Tanggung jawab:
 * - Set locale Indonesia & timezone Asia/Jakarta
 * - Strict mode Eloquent di development
 * - Konfigurasi Carbon ke bahasa Indonesia
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // ── Locale & Timezone Indonesia ──────────────────────────────────
        // Semua tampilan tanggal menggunakan format lokal Indonesia
        app()->setLocale(config('app.locale', 'id'));
        Carbon::setLocale('id');
        date_default_timezone_set(config('app.timezone', 'Asia/Jakarta'));

        // ── Strict Mode Eloquent (hanya saat development) ─────────────────
        // Mencegah lazy loading (N+1), kolom yang tidak boleh null, dll.
        Model::shouldBeStrict(! app()->isProduction());

        // ── Paksa HTTPS di produksi ───────────────────────────────────────
        if (app()->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
