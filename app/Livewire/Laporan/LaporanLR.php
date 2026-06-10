<?php

namespace App\Livewire\Laporan;

use App\Models\Cabang;
use App\Services\LaporanService;
use Livewire\Component;

/**
 * Komponen Livewire: Laporan Laba Rugi.
 * Filter: cabang, periode (YYYY-MM). Export PDF.
 */
class LaporanLR extends Component
{
    public string     $periode;
    public int|string $cabangId = '';
    public ?array     $data     = null;
    public bool       $loading  = false;

    public function mount(): void
    {
        if (! auth()->user()->can('laporan.view')) {
            abort(403, 'Tidak ada izin melihat laporan.');
        }

        $this->periode = date('Y-m');
    }

    public function tampilkan(LaporanService $laporanService): void
    {
        $this->validate([
            'periode'  => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'cabangId' => 'nullable|exists:arunika_cabang,id',
        ]);

        $this->loading = true;

        try {
            $this->data = $laporanService->laporanLR(
                $this->periode,
                $this->cabangId ?: null
            );
        } catch (\Throwable $e) {
            session()->flash('error', 'Gagal memuat laporan L/R: ' . $e->getMessage());
            $this->data = null;
        } finally {
            $this->loading = false;
        }
    }

    public function render()
    {
        $cabangList = Cabang::where('aktif', true)->orderBy('nama')->get();

        return view('livewire.laporan.laporan-l-r', [
            'cabangList' => $cabangList,
        ])->layout('layouts.app', ['title' => 'Laporan Laba Rugi']);
    }
}
