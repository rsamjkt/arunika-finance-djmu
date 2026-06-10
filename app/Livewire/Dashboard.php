<?php

namespace App\Livewire;

use App\Models\Cabang;
use App\Models\Coa;
use App\Models\Jurnal;
use App\Models\KasirHarian;
use App\Models\Stok;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * Komponen Livewire Dashboard utama DJMU Finance.
 *
 * Menampilkan:
 * - KPI cards: cabang aktif, total COA, stok item, transaksi bulan ini
 * - Tabel 5 jurnal terbaru
 * - Tabel 5 kasir terbaru
 * - Alert stok di bawah minimum
 */
final class Dashboard extends Component
{
    /**
     * Render dashboard dengan data KPI dan tabel ringkasan.
     */
    public function render(): \Illuminate\View\View
    {
        $bulanIni  = Carbon::now()->month;
        $tahunIni  = Carbon::now()->year;

        // ── KPI Cards ─────────────────────────────────────────────────────
        $totalCabangAktif = Cabang::where('aktif', true)->count();

        $totalCoa = Coa::where('aktif', true)->count();

        $totalStokItem = Stok::where('qty', '>', 0)->count();

        $transaksibulanIni = Jurnal::where('status', 'posted')
            ->whereYear('tgl', $tahunIni)
            ->whereMonth('tgl', $bulanIni)
            ->count();

        // ── 5 Jurnal terbaru ───────────────────────────────────────────────
        $jurnalTerbaru = Jurnal::with(['cabang'])
            ->withSum('details as total_debit', 'debit')
            ->where('status', 'posted')
            ->orderByDesc('tgl')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        // ── 5 Kasir terbaru ───────────────────────────────────────────────
        $kasirTerbaru = KasirHarian::with('cabang')
            ->where('status', 'final')
            ->orderByDesc('tgl')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        // ── Stok di bawah minimum ─────────────────────────────────────────
        // Hanya tampilkan jika ada barang dengan min_stok > 0
        $stokMinimum = Stok::with(['barang', 'cabang'])
            ->whereHas('barang', fn ($q) => $q->where('min_stok', '>', 0))
            ->whereColumn('qty', '<=', DB::raw(
                '(SELECT min_stok FROM arunika_barang WHERE arunika_barang.id = arunika_stok.barang_id)'
            ))
            ->orderBy('qty')
            ->limit(10)
            ->get();

        // ── Total nilai transaksi kasir bulan ini ─────────────────────────
        $totalKasirBulanIni = KasirHarian::where('status', 'final')
            ->whereYear('tgl', $tahunIni)
            ->whereMonth('tgl', $bulanIni)
            ->sum('total_tagihan');

        return view('livewire.dashboard', [
            'totalCabangAktif'   => $totalCabangAktif,
            'totalCoa'           => $totalCoa,
            'totalStokItem'      => $totalStokItem,
            'transaksibulanIni'  => $transaksibulanIni,
            'jurnalTerbaru'      => $jurnalTerbaru,
            'kasirTerbaru'       => $kasirTerbaru,
            'stokMinimum'        => $stokMinimum,
            'totalKasirBulanIni' => $totalKasirBulanIni,
            'bulanIni'           => Carbon::now()->locale('id')->isoFormat('MMMM YYYY'),
        ])->layout('layouts.app', ['title' => 'Dashboard']);
    }
}
