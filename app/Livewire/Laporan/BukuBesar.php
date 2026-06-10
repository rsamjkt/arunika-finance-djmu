<?php

namespace App\Livewire\Laporan;

use App\Models\Cabang;
use App\Models\Coa;
use App\Services\LaporanService;
use Livewire\Component;

/**
 * Komponen Livewire: Buku Besar per COA.
 * Filter: COA, cabang, periode awal–akhir. Export Excel.
 */
class BukuBesar extends Component
{
    public int|string $coaId        = '';
    public int|string $cabangId     = '';
    public string     $periodeAwal;
    public string     $periodeAkhir;
    public ?array     $data         = null;
    public bool       $loading      = false;

    public function mount(): void
    {
        if (! auth()->user()->can('laporan.view')) {
            abort(403, 'Tidak ada izin melihat laporan.');
        }

        $this->periodeAwal  = date('Y-m', strtotime('first day of -1 month'));
        $this->periodeAkhir = date('Y-m');
    }

    public function tampilkan(LaporanService $laporanService): void
    {
        $this->validate([
            'coaId'        => 'required|exists:arunika_coa,id',
            'periodeAwal'  => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'periodeAkhir' => ['required', 'regex:/^\d{4}-\d{2}$/', 'gte:periodeAwal'],
            'cabangId'     => 'nullable|exists:arunika_cabang,id',
        ]);

        $this->loading = true;

        try {
            $this->data = $laporanService->bukuBesar(
                (int) $this->coaId,
                $this->periodeAwal,
                $this->periodeAkhir,
                $this->cabangId ?: null
            );
        } catch (\Throwable $e) {
            session()->flash('error', 'Gagal memuat buku besar: ' . $e->getMessage());
            $this->data = null;
        } finally {
            $this->loading = false;
        }
    }

    public function render()
    {
        $coaList    = Coa::where('aktif', true)->orderBy('kode_akun')->get();
        $cabangList = Cabang::where('aktif', true)->orderBy('nama')->get();

        return view('livewire.laporan.buku-besar', [
            'coaList'    => $coaList,
            'cabangList' => $cabangList,
        ])->layout('layouts.app', ['title' => 'Buku Besar']);
    }
}
