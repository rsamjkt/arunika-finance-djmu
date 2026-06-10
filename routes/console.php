<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled Tasks — DJMU Finance
|--------------------------------------------------------------------------
| Daftarkan semua jadwal cron di sini (Laravel 11+ style).
| Pastikan cron Laravel sudah ditambah di crontab:
|   * * * * * cd /path/djmu-finance && php artisan schedule:run >> /dev/null 2>&1
*/

// Penyusutan bulanan aset tetap: tiap tgl 1 pukul 01:00
Schedule::command('djmu:penyusutan-bulanan')->monthlyOn(1, '01:00');

// Backup database harian pukul 02:00
Schedule::command('djmu:backup-db')->dailyAt('02:00');
