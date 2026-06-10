<?php

namespace App\Livewire\Khanza;

use App\Models\Cabang;
use App\Models\RekonsiliasiLog;
use App\Services\KhanzaService;
use Livewire\Component;

/**
 * Komponen Livewire: Dashboard rekonsiliasi Khanza per cabang & periode.
 * Menampilkan ringkasan selisih tindakan, obat, pasien per cabang.
 */
class RekonsiliasiBoardIndex extends Component
{
    public string $periode;
    public ?int   $filterCabang = null;

    public bool   $sedangSync = false;

    public function mount(): void
    {
        if (! auth()->user()->can('khanza.view')) {
            abort(403, 'Tidak ada izin melihat rekonsiliasi Khanza.');
        }

        $this->periode = date('Y-m');
    }

    public function syncCabang(int $cabangId, KhanzaService $khanzaService): void
    {
        if (! auth()->user()->can('khanza.sync')) {
            $this->dispatch('error', 'Tidak ada izin melakukan sync.');
            return;
        }

        $this->sedangSync = true;

        try {
            $cabang = Cabang::findOrFail($cabangId);
            $hasil  = $khanzaService->syncTindakan($cabang, $this->periode);

            session()->flash('ok', "Sync {$cabang->nama} {$this->periode} selesai. Cocok: {$hasil['cocok']}, Selisih: {$hasil['selisih']}.");
        } catch (\Throwable $e) {
            session()->flash('error', 'Sync gagal: ' . $e->getMessage());
        } finally {
            $this->sedangSync = false;
        }
    }

    public function render()
    {
        $cabangKhanza = Cabang::where('sumber_data', 'khanza')
            ->where('aktif', true)
            ->orderBy('nama')
            ->get();

        // Ringkasan rekonsiliasi per cabang untuk periode dipilih
        $rekonsData = RekonsiliasiLog::where('periode', $this->periode)
            ->when($this->filterCabang, fn ($q) => $q->where('cabang_id', $this->filterCabang))
            ->with('cabang')
            ->orderBy('created_at', 'desc')
            ->get()
            ->groupBy('cabang_id');

        return view('livewire.khanza.rekonsiliasi-board-index', [
            'cabangKhanza' => $cabangKhanza,
            'rekonsData'   => $rekonsData,
        ])->layout('layouts.app', ['title' => 'Rekonsiliasi Khanza']);
    }
}
