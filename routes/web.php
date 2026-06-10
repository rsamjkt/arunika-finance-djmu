<?php

use App\Http\Controllers\ProfileController;
use App\Livewire\Dashboard;
use App\Livewire\Akuntansi\JurnalIndex;
use App\Livewire\Akuntansi\JurnalUmum;
use App\Livewire\Aset\AsetIndex;
use App\Livewire\Aset\PenyusutanBulanan;
use App\Livewire\Import\ImportBatchIndex;
use App\Livewire\Kasir\KasirHarian as KasirHarianForm;
use App\Livewire\Kasir\KasirIndex;
use App\Livewire\Khanza\RekonsiliasiBoardIndex;
use App\Livewire\Laporan\BukuBesar;
use App\Livewire\Laporan\LaporanLR;
use App\Livewire\Laporan\NeracaSaldo;
use App\Livewire\Pembelian\BayarHutangForm;
use App\Livewire\Pembelian\HutangIndex;
use App\Livewire\Pembelian\PenerimaanForm;
use App\Livewire\Pembelian\PurchaseOrderForm as PoForm;
use App\Livewire\Pembelian\PurchaseOrderIndex as PoIndex;
use App\Livewire\Persediaan\SerahTerima;
use App\Livewire\Persediaan\StokIndex;
use App\Livewire\Persediaan\TransferStok;
use App\Livewire\Piutang\PiutangIndex;
use App\Livewire\Sistem\PenggunaIndex;
use App\Livewire\Sistem\SettingIndex;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — DJMU Finance
|--------------------------------------------------------------------------
| Semua route yang membutuhkan autentikasi dibungkus middleware auth.
| Permission granular menggunakan Spatie Permission (middleware 'permission').
|--------------------------------------------------------------------------
*/

// ── Halaman publik: alihkan root ke login ────────────────────────────────
Route::get('/', function () {
    return redirect()->route('login');
});

// ── Breeze Auth Routes (login, register, password reset, dll) ────────────
require __DIR__.'/auth.php';

// ── Route yang butuh autentikasi ─────────────────────────────────────────
Route::middleware(['auth', 'verified'])->group(function () {

    // Dashboard utama — Livewire component dengan KPI dan ringkasan
    Route::get('/dashboard', Dashboard::class)->name('dashboard');

    // ── Profil pengguna (dari Breeze) ────────────────────────────────────
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ── Master Data ──────────────────────────────────────────────────────
    // Semua route master butuh minimal permission master.view
    Route::prefix('master')->name('master.')->middleware('permission:master.view')->group(function () {

        // Daftar cabang klinik
        Route::get('/cabang', function () {
            return view('master.cabang');
        })->name('cabang.index');

        // Bagan Akun (COA) — permission khusus coa.view
        Route::get('/coa', function () {
            return view('master.coa');
        })->name('coa.index')->middleware('permission:coa.view');

        // Barang & Obat
        Route::get('/barang', function () {
            return view('master.barang');
        })->name('barang.index')->middleware('permission:master.manage');

        // Vendor / Pemasok
        Route::get('/vendor', function () {
            return view('master.vendor');
        })->name('vendor.index')->middleware('permission:master.manage');

        // Tarif Tindakan
        Route::get('/tarif', function () {
            return view('master.tarif');
        })->name('tarif.index')->middleware('permission:master.manage');
    });

    // ── Sistem (Pengguna & Pengaturan) ───────────────────────────────────────
    Route::prefix('sistem')->name('sistem.')->middleware('auth')->group(function () {
        Route::get('/pengguna', PenggunaIndex::class)
            ->middleware('permission:sistem.user')
            ->name('pengguna');
        Route::get('/setting', SettingIndex::class)
            ->middleware('permission:sistem.setting')
            ->name('setting');
    });

    // ── Akuntansi & Jurnal ──────────────────────────────────────────────
    Route::middleware(['auth', 'permission:jurnal.view'])->group(function () {
        Route::get('/akuntansi/jurnal', JurnalIndex::class)->name('akuntansi.jurnal');
    });

    Route::middleware(['auth', 'permission:jurnal.create'])->group(function () {
        Route::get('/akuntansi/jurnal/buat', JurnalUmum::class)->name('akuntansi.jurnal.buat');
    });

    // ── Kasir Harian (Fase 6) ────────────────────────────────────────────
    Route::middleware(['auth'])->prefix('kasir')->name('kasir.')->group(function () {
        Route::get('/', KasirIndex::class)
            ->middleware('permission:kasir.view')
            ->name('index');
        Route::get('/buat', KasirHarianForm::class)
            ->middleware('permission:kasir.create')
            ->name('buat');
    });

    // ── Pembelian & Hutang (Fase 5) ──────────────────────────────────────
    Route::middleware(['auth'])->prefix('pembelian')->name('pembelian.')->group(function () {
        // Purchase Order
        Route::get('/po', PoIndex::class)
            ->middleware('permission:pembelian.view')
            ->name('po');
        Route::get('/po/buat', PoForm::class)
            ->middleware('permission:pembelian.create')
            ->name('po.buat');
        Route::get('/po/{poId}/penerimaan', PenerimaanForm::class)
            ->middleware('permission:pembelian.create')
            ->name('po.penerimaan');

        // Hutang Usaha
        Route::get('/hutang', HutangIndex::class)
            ->middleware('permission:hutang.view')
            ->name('hutang');
        Route::get('/hutang/{hutangId}/bayar', BayarHutangForm::class)
            ->middleware('permission:hutang.bayar')
            ->name('hutang.bayar');
    });

    // ── Piutang Pasien (Fase 6) ──────────────────────────────────────────
    Route::middleware(['auth'])->prefix('piutang')->name('piutang.')->group(function () {
        Route::get('/', PiutangIndex::class)
            ->middleware('permission:piutang.view')
            ->name('index');
    });

    // ── Persediaan Multi-Cabang (Fase 4) ────────────────────────────────
    Route::middleware(['auth'])->prefix('persediaan')->name('persediaan.')->group(function () {
        // Saldo stok per cabang — butuh permission persediaan.view
        Route::get('/stok', StokIndex::class)
            ->middleware('permission:persediaan.view')
            ->name('stok');

        // Form transfer antar-cabang — butuh permission persediaan.transfer
        Route::get('/transfer', TransferStok::class)
            ->middleware('permission:persediaan.transfer')
            ->name('transfer');

        // Daftar & konfirmasi serah-terima in_transit — butuh permission persediaan.serah_terima
        Route::get('/serah-terima', SerahTerima::class)
            ->middleware('permission:persediaan.serah_terima')
            ->name('serah_terima');
    });

    // ── Aset Tetap (Fase 7A) ─────────────────────────────────────────────
    Route::middleware(['auth'])->prefix('aset')->name('aset.')->group(function () {
        Route::get('/', AsetIndex::class)
            ->middleware('permission:aset.view')
            ->name('index');
        Route::get('/penyusutan', PenyusutanBulanan::class)
            ->middleware('permission:aset.penyusutan')
            ->name('penyusutan');
    });

    // ── Laporan (Fase 8) ─────────────────────────────────────────────────
    Route::middleware(['auth'])->prefix('laporan')->name('laporan.')->group(function () {
        Route::get('/neraca-saldo', NeracaSaldo::class)
            ->middleware('permission:laporan.view')
            ->name('neraca_saldo');
        Route::get('/laba-rugi', LaporanLR::class)
            ->middleware('permission:laporan.view')
            ->name('lr');
        Route::get('/buku-besar', BukuBesar::class)
            ->middleware('permission:laporan.view')
            ->name('buku_besar');
    });

    // ── Khanza Rekonsiliasi (Fase 7B) ─────────────────────────────────────
    Route::middleware(['auth'])->prefix('khanza')->name('khanza.')->group(function () {
        Route::get('/rekonsiliasi', RekonsiliasiBoardIndex::class)
            ->middleware('permission:khanza.view')
            ->name('rekonsiliasi');
    });

    // ── Import Batch (Fase 7B) ────────────────────────────────────────────
    Route::middleware(['auth'])->prefix('import')->name('import.')->group(function () {
        Route::get('/', ImportBatchIndex::class)
            ->middleware('permission:import.view')
            ->name('index');
    });
});
