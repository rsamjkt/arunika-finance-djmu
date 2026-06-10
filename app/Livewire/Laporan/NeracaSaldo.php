<?php

namespace App\Livewire\Laporan;

use App\Models\Cabang;
use App\Services\LaporanService;
use Livewire\Component;

/**
 * Komponen Livewire: Neraca Saldo.
 * Filter: cabang, tanggal. Export Excel.
 */
class NeracaSaldo extends Component
{
    public string $tgl;
    public int|string $cabangId = '';
    public ?array     $data     = null;
    public bool       $loading  = false;

    public function mount(): void
    {
        if (! auth()->user()->can('laporan.view')) {
            abort(403, 'Tidak ada izin melihat laporan.');
        }

        $this->tgl = date('Y-m-d');
    }

    public function tampilkan(LaporanService $laporanService): void
    {
        $this->validate([
            'tgl'      => 'required|date',
            'cabangId' => 'nullable|exists:arunika_cabang,id',
        ]);

        $this->loading = true;

        try {
            $this->data = $laporanService->neracaSaldo(
                $this->tgl,
                $this->cabangId ?: null
            );
        } catch (\Throwable $e) {
            session()->flash('error', 'Gagal memuat neraca saldo: ' . $e->getMessage());
            $this->data = null;
        } finally {
            $this->loading = false;
        }
    }

    public function render()
    {
        $cabangList = Cabang::where('aktif', true)->orderBy('nama')->get();

        return view('livewire.laporan.neraca-saldo', [
            'cabangList' => $cabangList,
        ])->layout('layouts.app', ['title' => 'Neraca Saldo']);
    }
}
