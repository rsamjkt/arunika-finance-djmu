<?php

namespace App\Livewire\Kasir;

use App\Models\Cabang;
use App\Models\KasirHarian as KasirHarianModel;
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
 * Komponen PowerGrid: Daftar Transaksi Kasir Harian.
 *
 * Filter: cabang, tanggal, jaminan, shift, status.
 * Aksi: void (dengan konfirmasi).
 */
final class KasirIndex extends PowerGridComponent
{
    public string     $tableName    = 'kasir-index';
    public int|string $filterCabang = '';
    public string     $filterTgl    = '';
    public string     $filterJaminan = '';

    public function mount(): void
    {
        if (! auth()->user()->can('kasir.view')) {
            abort(403, 'Tidak ada izin melihat data kasir.');
        }
    }

    public function datasource()
    {
        return KasirHarianModel::query()
            ->with(['cabang'])
            ->when($this->filterCabang,  fn ($q) => $q->where('cabang_id', $this->filterCabang))
            ->when($this->filterTgl,     fn ($q) => $q->where('tgl', $this->filterTgl))
            ->when($this->filterJaminan, fn ($q) => $q->where('jaminan', $this->filterJaminan))
            ->orderByDesc('tgl')
            ->orderByDesc('id');
    }

    public function setUp(): array
    {
        return [
            PowerGrid::header()->showSearchInput(),
            PowerGrid::footer()->showPerPage(15)->showRecordCount(),
        ];
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('no_transaksi')
            ->add('tgl_fmt', fn ($k) => \Carbon\Carbon::parse($k->tgl)->format('d/m/Y'))
            ->add('shift_label', fn ($k) => $k->labelShift())
            ->add('nama_pasien')
            ->add('jaminan_label', fn ($k) => $k->labelJaminan())
            ->add('total_tagihan_fmt', fn ($k) => 'Rp ' . number_format((float)$k->total_tagihan, 0, ',', '.'))
            ->add('ar_bulan_ini_fmt', fn ($k) => $k->ar_bulan_ini > 0 ? 'Rp ' . number_format((float)$k->ar_bulan_ini, 0, ',', '.') : '-')
            ->add('status')
            ->add('cabang_nama', fn ($k) => $k->cabang->nama ?? '-');
    }

    public function columns(): array
    {
        return [
            Column::make('No Transaksi', 'no_transaksi')->sortable()->searchable(),
            Column::make('Tanggal', 'tgl_fmt', 'tgl')->sortable(),
            Column::make('Shift', 'shift_label'),
            Column::make('Pasien', 'nama_pasien')->searchable(),
            Column::make('Jaminan', 'jaminan_label'),
            Column::make('Cabang', 'cabang_nama'),
            Column::make('Total Tagihan', 'total_tagihan_fmt', 'total_tagihan')->sortable(),
            Column::make('Piutang', 'ar_bulan_ini_fmt'),
            Column::make('Status', 'status'),
            Column::action('Aksi'),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('jaminan', 'jaminan')->dataSource([
                ['value' => 'BPJS',     'label' => 'BPJS'],
                ['value' => 'Swasta',   'label' => 'Swasta'],
                ['value' => 'Asuransi', 'label' => 'Asuransi'],
            ])->optionValue('value')->optionLabel('label'),
            Filter::datepicker('tgl', 'tgl'),
        ];
    }

    public function actions(KasirHarianModel $kasir): array
    {
        if ($kasir->status === 'void') {
            return [];
        }

        $aksi = [];

        if (auth()->user()->can('kasir.void')) {
            $aksi[] = Button::add('void')
                ->slot('Void')
                ->class('btn btn-sm btn-danger')
                ->dispatch('voidKasir', ['kasirId' => $kasir->id]);
        }

        return $aksi;
    }

    #[On('voidKasir')]
    public function voidKasir(int $kasirId): void
    {
        if (! auth()->user()->can('kasir.void')) {
            $this->dispatch('notify', type: 'error', pesan: 'Tidak ada izin void transaksi.');
            return;
        }

        try {
            $kasir = KasirHarianModel::findOrFail($kasirId);
            app(KasirService::class)->voidKasir($kasir, 'Void manual oleh ' . auth()->user()->name, auth()->id());
            $this->dispatch('notify', type: 'success', pesan: "Transaksi {$kasir->no_transaksi} berhasil di-void.");
        } catch (\Throwable $e) {
            $this->dispatch('notify', type: 'error', pesan: $e->getMessage());
        }
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.kasir.kasir-index')->layout('layouts.app', ['title' => 'Kasir Harian']);
    }
}
