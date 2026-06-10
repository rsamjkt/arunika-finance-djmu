<?php

namespace App\Livewire\Aset;

use App\Services\AsetService;
use Livewire\Component;

/**
 * Komponen Livewire: Form trigger penyusutan bulanan + preview hasil.
 */
class PenyusutanBulanan extends Component
{
    public int    $bulan;
    public int    $tahun;
    public ?array $hasilPenyusutan = null;
    public bool   $sedangMemproses = false;

    public function mount(): void
    {
        if (! auth()->user()->can('aset.penyusutan')) {
            abort(403, 'Tidak ada izin menjalankan penyusutan.');
        }

        // Default: bulan berjalan
        $this->bulan = (int) date('n');
        $this->tahun = (int) date('Y');
    }

    public function jalankan(AsetService $asetService): void
    {
        $this->validate([
            'bulan' => 'required|integer|min:1|max:12',
            'tahun' => 'required|integer|min:2020|max:2099',
        ]);

        $this->sedangMemproses = true;

        try {
            $this->hasilPenyusutan = $asetService->jalankanPenyusutanBulanan(
                $this->bulan,
                $this->tahun,
                auth()->id()
            );

            $diproses = $this->hasilPenyusutan['diproses'];
            $gagal    = $this->hasilPenyusutan['gagal'];

            if ($gagal > 0) {
                session()->flash('warning', "Penyusutan selesai dengan {$gagal} error. Diproses: {$diproses}.");
            } else {
                session()->flash('ok', "Penyusutan {$this->bulan}/{$this->tahun} berhasil. Diproses: {$diproses} aset.");
            }
        } catch (\Throwable $e) {
            session()->flash('error', 'Gagal menjalankan penyusutan: ' . $e->getMessage());
        } finally {
            $this->sedangMemproses = false;
        }
    }

    public function render()
    {
        return view('livewire.aset.penyusutan-bulanan')->layout('layouts.app', ['title' => 'Penyusutan Bulanan']);
    }
}
