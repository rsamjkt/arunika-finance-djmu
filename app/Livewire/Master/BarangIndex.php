<?php

namespace App\Livewire\Master;

use App\Models\Barang;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

/**
 * Komponen Livewire full-page: Daftar Barang/Obat (Master Data).
 *
 * Menampilkan tabel barang menggunakan PowerGrid dengan:
 * - Kolom: kode, kode_khanza, nama, kategori, satuan, harga_beli, harga_jual, kena_ppn, aktif
 * - Action: edit, toggle aktif
 * - Filter per kategori dan aktif
 */
final class BarangIndex extends PowerGridComponent
{
    /**
     * Judul tabel PowerGrid.
     */
    public string $tableName = 'barang-index';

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
        return Barang::query()->orderBy('kode');
    }

    /**
     * Definisi fields untuk PowerGrid.
     */
    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('kode')
            ->add('kode_khanza')
            ->add('nama')
            ->add('satuan')
            ->add('kategori')
            ->add('harga_beli')
            ->add('harga_jual')
            ->add('kena_ppn')
            ->add('min_stok')
            ->add('aktif')
            ->add('aktif_label', fn (Barang $b) => $b->aktif
                ? '<span class="badge bg-success">Aktif</span>'
                : '<span class="badge bg-secondary">Nonaktif</span>')
            ->add('kategori_label', fn (Barang $b) => match ($b->kategori) {
                'Obat'       => '<span class="badge bg-primary">Obat</span>',
                'BMHP'       => '<span class="badge bg-info text-dark">BMHP</span>',
                'Consumable' => '<span class="badge bg-warning text-dark">Consumable</span>',
                'Lab'        => '<span class="badge bg-secondary">Lab</span>',
                default      => $b->kategori,
            })
            ->add('harga_beli_fmt', fn (Barang $b) => 'Rp ' . number_format((float) $b->harga_beli, 0, ',', '.'))
            ->add('harga_jual_fmt', fn (Barang $b) => 'Rp ' . number_format((float) $b->harga_jual, 0, ',', '.'))
            ->add('kena_ppn_label', fn (Barang $b) => $b->kena_ppn
                ? '<span class="badge bg-success">PPN</span>'
                : '<span class="badge bg-light text-dark border">Non-PPN</span>');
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

            Column::make('Kode Khanza', 'kode_khanza')
                ->searchable(),

            Column::make('Nama Barang', 'nama')
                ->sortable()
                ->searchable(),

            Column::make('Kategori', 'kategori_label', 'kategori')
                ->sortable(),

            Column::make('Satuan', 'satuan')
                ->sortable(),

            Column::make('Harga Beli', 'harga_beli_fmt', 'harga_beli')
                ->sortable()
                ->bodyAttribute('class', 'text-end font-monospace'),

            Column::make('Harga Jual', 'harga_jual_fmt', 'harga_jual')
                ->sortable()
                ->bodyAttribute('class', 'text-end font-monospace'),

            Column::make('PPN', 'kena_ppn_label', 'kena_ppn')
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
            Filter::select('kategori', 'kategori')
                ->dataSource([
                    ['value' => 'Obat',       'label' => 'Obat'],
                    ['value' => 'BMHP',       'label' => 'BMHP'],
                    ['value' => 'Consumable', 'label' => 'Consumable'],
                    ['value' => 'Lab',        'label' => 'Lab'],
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
    public function actions(Barang $row): array
    {
        $actions = [];

        if (auth()->user()->can('master.manage')) {
            $actions[] = Button::add('edit')
                ->slot('<i class="bi bi-pencil"></i>')
                ->class('btn btn-sm btn-outline-primary')
                ->tooltip('Edit Barang')
                ->dispatch('editBarang', ['id' => $row->id]);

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
     * @param  int  $id  ID barang
     */
    #[\Livewire\Attributes\On('toggleAktif')]
    public function toggleAktif(int $id): void
    {
        if (! auth()->user()->can('master.manage')) {
            $this->dispatch('notify', type: 'error', message: 'Tidak ada izin untuk mengubah status barang.');
            return;
        }

        $barang = Barang::findOrFail($id);
        $barang->update(['aktif' => ! $barang->aktif]);

        $status = $barang->fresh()->aktif ? 'diaktifkan' : 'dinonaktifkan';
        session()->flash('success', "Barang [{$barang->kode}] berhasil {$status}.");
    }
}
