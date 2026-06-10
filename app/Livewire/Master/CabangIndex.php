<?php

namespace App\Livewire\Master;

use App\Models\Cabang;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;
use PowerComponents\LivewirePowerGrid\Attributes\Rule;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

/**
 * Komponen Livewire full-page: Daftar Cabang (Master Data).
 *
 * Menampilkan tabel cabang menggunakan PowerGrid dengan:
 * - Kolom: kode, nama, tipe, sumber_data, aktif
 * - Action: edit, toggle aktif
 * - Filter per tipe dan sumber_data
 */
final class CabangIndex extends PowerGridComponent
{
    /**
     * Judul tabel PowerGrid.
     */
    public string $tableName = 'cabang-index';

    /**
     * Inisialisasi PowerGrid.
     */
    public function setUp(): array
    {
        return [
            PowerGrid::header()
                ->showSearchInput()
                ->showToggleColumns(),

            PowerGrid::footer()
                ->showPerPage(perPage: 15)
                ->showRecordCount(),
        ];
    }

    /**
     * Sumber data untuk PowerGrid.
     */
    public function datasource(): \Illuminate\Database\Eloquent\Builder
    {
        return Cabang::query()->orderBy('kode');
    }

    /**
     * Definisi fields untuk PowerGrid.
     */
    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('kode')
            ->add('nama')
            ->add('tipe')
            ->add('sumber_data')
            ->add('aktif')
            ->add('aktif_label', fn (Cabang $c) => $c->aktif
                ? '<span class="badge bg-success">Aktif</span>'
                : '<span class="badge bg-secondary">Nonaktif</span>')
            ->add('sumber_data_label', fn (Cabang $c) => match ($c->sumber_data) {
                'khanza' => '<span class="badge bg-info text-dark">Khanza</span>',
                'import' => '<span class="badge bg-warning text-dark">Import</span>',
                'manual' => '<span class="badge bg-light text-dark border">Manual</span>',
                default  => $c->sumber_data,
            })
            ->add('tipe_label', fn (Cabang $c) => match ($c->tipe) {
                'klinik'       => '<span class="badge bg-primary">Klinik</span>',
                'mitra'        => '<span class="badge bg-purple text-white" style="background:#6f42c1!important">Mitra</span>',
                'gudang_pusat' => '<span class="badge bg-dark">Gudang Pusat</span>',
                default        => $c->tipe,
            });
    }

    /**
     * Definisi kolom yang ditampilkan.
     */
    public function columns(): array
    {
        return [
            Column::make('Kode', 'kode')
                ->sortable()
                ->searchable()
                ->bodyAttribute('class', 'fw-bold font-monospace'),

            Column::make('Nama Cabang', 'nama')
                ->sortable()
                ->searchable(),

            Column::make('Tipe', 'tipe_label', 'tipe')
                ->sortable(),

            Column::make('Sumber Data', 'sumber_data_label', 'sumber_data')
                ->sortable(),

            Column::make('Status', 'aktif_label', 'aktif')
                ->sortable(),

            Column::action('Aksi'),
        ];
    }

    /**
     * Definisi filter.
     */
    public function filters(): array
    {
        return [
            Filter::select('tipe', 'tipe')
                ->dataSource([
                    ['value' => 'klinik',       'label' => 'Klinik'],
                    ['value' => 'mitra',         'label' => 'Mitra'],
                    ['value' => 'gudang_pusat',  'label' => 'Gudang Pusat'],
                ])
                ->optionValue('value')
                ->optionLabel('label'),

            Filter::select('sumber_data', 'sumber_data')
                ->dataSource([
                    ['value' => 'khanza', 'label' => 'Khanza'],
                    ['value' => 'import', 'label' => 'Import'],
                    ['value' => 'manual', 'label' => 'Manual'],
                ])
                ->optionValue('value')
                ->optionLabel('label'),

            Filter::boolean('aktif')
                ->label('Aktif', 'Nonaktif'),
        ];
    }

    /**
     * Tombol aksi per baris.
     */
    public function actions(Cabang $row): array
    {
        $actions = [];

        // Tombol edit — hanya untuk yang punya permission master.manage
        if (auth()->user()->can('master.manage')) {
            $actions[] = Button::add('edit')
                ->slot('<i class="bi bi-pencil"></i>')
                ->class('btn btn-sm btn-outline-primary')
                ->tooltip('Edit Cabang')
                ->dispatch('editCabang', ['id' => $row->id]);

            // Tombol toggle aktif
            $actions[] = Button::add('toggle-aktif')
                ->slot($row->aktif
                    ? '<i class="bi bi-toggle-on text-success"></i>'
                    : '<i class="bi bi-toggle-off text-secondary"></i>')
                ->class('btn btn-sm btn-outline-secondary')
                ->tooltip($row->aktif ? 'Nonaktifkan' : 'Aktifkan')
                ->dispatch('toggleAktif', ['id' => $row->id]);
        }

        return $actions;
    }

    /**
     * Listener event toggle aktif dari PowerGrid.
     *
     * @param  int  $id  ID cabang
     */
    #[\Livewire\Attributes\On('toggleAktif')]
    public function toggleAktif(int $id): void
    {
        // Cek permission
        if (! auth()->user()->can('master.manage')) {
            $this->dispatch('notify', type: 'error', message: 'Tidak ada izin untuk mengubah status cabang.');
            return;
        }

        $cabang = Cabang::findOrFail($id);
        $cabang->update(['aktif' => ! $cabang->aktif]);

        $status = $cabang->fresh()->aktif ? 'diaktifkan' : 'dinonaktifkan';
        session()->flash('success', "Cabang [{$cabang->kode}] berhasil {$status}.");
    }
}
