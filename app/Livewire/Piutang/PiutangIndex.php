<?php

namespace App\Livewire\Piutang;

use App\Models\Cabang;
use App\Models\PiutangPasien;
use App\Services\KasirService;
use Livewire\Attributes\Computed;
use Livewire\Component;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

/**
 * Komponen PowerGrid: Daftar Piutang Pasien.
 *
 * Filter: cabang, periode, status, nama/ref pasien.
 * Aksi: bayar piutang.
 */
final class PiutangIndex extends PowerGridComponent
{
    public string $tableName = 'piutang-index';
    public string $filterPeriode = '';
    public int|string $filterCabang = '';
    public string $filterStatus = '';

    public function mount(): void
    {
        if (! auth()->user()->can('piutang.view')) {
            abort(403, 'Tidak ada izin melihat piutang pasien.');
        }

        $this->filterPeriode = now()->format('Y-m');
    }

    public function datasource()
    {
        return PiutangPasien::query()
            ->with(['cabang'])
            ->when($this->filterCabang,  fn ($q) => $q->where('cabang_id', $this->filterCabang))
            ->when($this->filterPeriode, fn ($q) => $q->where('periode', $this->filterPeriode))
            ->when($this->filterStatus,  fn ($q) => $q->where('status', $this->filterStatus))
            ->orderByDesc('periode')
            ->orderBy('pasien_ref');
    }

    public function setUp(): array
    {
        return [
            PowerGrid::header()->showSearchInput(),
            PowerGrid::footer()->showPerPage()->showRecordCount(),
        ];
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('pasien_ref')
            ->add('nama_pasien')
            ->add('cabang_nama', fn ($p) => $p->cabang->nama ?? '-')
            ->add('periode')
            ->add('jumlah_fmt', fn ($p) => 'Rp ' . number_format((float)$p->jumlah, 0, ',', '.'))
            ->add('sisa_fmt', fn ($p) => 'Rp ' . number_format((float)$p->sisa, 0, ',', '.'))
            ->add('status_label', fn ($p) => $p->labelStatus())
            ->add('status');
    }

    public function columns(): array
    {
        return [
            Column::make('No RM', 'pasien_ref')->sortable()->searchable(),
            Column::make('Nama Pasien', 'nama_pasien')->sortable()->searchable(),
            Column::make('Cabang', 'cabang_nama'),
            Column::make('Periode', 'periode')->sortable(),
            Column::make('Jumlah', 'jumlah_fmt', 'jumlah'),
            Column::make('Sisa', 'sisa_fmt', 'sisa')->sortable(),
            Column::make('Status', 'status_label', 'status'),
            Column::action('Aksi'),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::inputText('nama_pasien', 'nama_pasien')->placeholder('Cari nama pasien...'),
            Filter::inputText('pasien_ref', 'pasien_ref')->placeholder('No RM...'),
            Filter::select('status', 'status')->dataSource([
                ['value' => 'belum',    'label' => 'Belum Lunas'],
                ['value' => 'sebagian', 'label' => 'Sebagian'],
                ['value' => 'lunas',    'label' => 'Lunas'],
            ])->optionValue('value')->optionLabel('label'),
        ];
    }

    public function actions(PiutangPasien $piutang): array
    {
        if ($piutang->status === 'lunas') return [];

        return [
            Button::add('bayar')
                ->slot('Bayar')
                ->class('btn btn-sm btn-success')
                ->dispatch('bukaBayarPiutang', ['piutangId' => $piutang->id]),
        ];
    }

    // Modal bayar piutang inline
    public bool $modalBayar = false;
    public int $piutangBayarId = 0;
    public string $jumlahBayar = '0';
    public int|string $akunBankBayarId = '';
    public bool $savingBayar = false;

    #[On('bukaBayarPiutang')]
    public function bukaBayarPiutang(int $piutangId): void
    {
        $this->piutangBayarId = $piutangId;
        $piutang              = PiutangPasien::findOrFail($piutangId);
        $this->jumlahBayar    = (string) $piutang->sisa;
        $this->modalBayar     = true;
    }

    public function simpanBayarPiutang(): void
    {
        if ($this->savingBayar) return;
        $this->savingBayar = true;

        try {
            $piutang = PiutangPasien::findOrFail($this->piutangBayarId);
            app(KasirService::class)->bayarPiutang(
                $piutang,
                (float) $this->jumlahBayar,
                (int) $this->akunBankBayarId,
                auth()->id()
            );

            $this->modalBayar   = false;
            $this->jumlahBayar  = '0';
            $this->dispatch('notify', type: 'success', pesan: 'Pembayaran piutang berhasil disimpan.');
        } catch (\Throwable $e) {
            $this->addError('bayar', $e->getMessage());
        } finally {
            $this->savingBayar = false;
        }
    }

    #[Computed]
    public function akunBankList(): \Illuminate\Database\Eloquent\Collection
    {
        return \App\Models\AkunBank::where('aktif', true)->orderBy('nama')->get(['id', 'nama']);
    }

    #[Computed]
    public function totalSisaPiutang(): float
    {
        return PiutangPasien::whereIn('status', ['belum', 'sebagian'])
            ->when($this->filterPeriode, fn ($q) => $q->where('periode', $this->filterPeriode))
            ->sum('sisa');
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.piutang.piutang-index')->layout('layouts.app', ['title' => 'Piutang Pasien']);
    }
}
