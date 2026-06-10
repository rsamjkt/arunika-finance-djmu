<?php

namespace App\Livewire\Master;

use App\Models\Vendor;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

/**
 * Komponen Livewire full-page: Daftar Vendor / Pemasok (Master Data).
 *
 * Menampilkan tabel vendor menggunakan PowerGrid dengan:
 * - Kolom: kode, nama, email, telp, npwp, pkp_label, term_label, aktif_label
 * - Action: edit, toggle aktif
 * - Filter: is_pkp, aktif
 */
final class VendorIndex extends PowerGridComponent
{
    /**
     * Judul tabel PowerGrid.
     */
    public string $tableName = 'vendor-index';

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
        return Vendor::query()->orderBy('kode');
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
            ->add('email')
            ->add('telp')
            ->add('npwp')
            ->add('is_pkp')
            ->add('term_pembayaran_hari')
            ->add('aktif')
            ->add('aktif_label', fn (Vendor $v) => $v->aktif
                ? '<span class="badge bg-success">Aktif</span>'
                : '<span class="badge bg-secondary">Nonaktif</span>')
            ->add('pkp_label', fn (Vendor $v) => $v->is_pkp
                ? '<span class="badge bg-success">PKP</span>'
                : '<span class="badge bg-secondary">Non-PKP</span>')
            ->add('term_label', fn (Vendor $v) => $v->term_pembayaran_hari . ' hari');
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

            Column::make('Nama Vendor', 'nama')
                ->sortable()
                ->searchable(),

            Column::make('Email', 'email'),

            Column::make('Telepon', 'telp'),

            Column::make('NPWP', 'npwp'),

            Column::make('PKP', 'pkp_label', 'is_pkp')
                ->sortable(),

            Column::make('Term Bayar', 'term_label', 'term_pembayaran_hari')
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
            Filter::boolean('is_pkp')
                ->label('PKP', 'Non-PKP'),

            Filter::boolean('aktif')
                ->label('Aktif', 'Nonaktif'),
        ];
    }

    /**
     * Tombol aksi per baris.
     */
    public function actions(Vendor $row): array
    {
        $actions = [];

        if (auth()->user()->can('master.manage')) {
            $actions[] = Button::add('edit')
                ->slot('<i class="bi bi-pencil"></i>')
                ->class('btn btn-sm btn-outline-primary')
                ->tooltip('Edit Vendor')
                ->dispatch('editVendor', ['id' => $row->id]);

            $actions[] = Button::add('toggle-aktif')
                ->slot($row->aktif
                    ? '<i class="bi bi-toggle-on text-success"></i>'
                    : '<i class="bi bi-toggle-off text-secondary"></i>')
                ->class('btn btn-sm btn-outline-secondary')
                ->tooltip($row->aktif ? 'Nonaktifkan' : 'Aktifkan')
                ->dispatch('toggleAktifVendor', ['id' => $row->id]);
        }

        return $actions;
    }

    /**
     * Listener event toggle aktif vendor.
     *
     * @param  int  $id  ID vendor
     */
    #[\Livewire\Attributes\On('toggleAktifVendor')]
    public function toggleAktifVendor(int $id): void
    {
        if (! auth()->user()->can('master.manage')) {
            $this->dispatch('notify', type: 'error', message: 'Tidak ada izin untuk mengubah status vendor.');
            return;
        }

        $vendor = Vendor::findOrFail($id);
        $vendor->update(['aktif' => ! $vendor->aktif]);

        $status = $vendor->fresh()->aktif ? 'diaktifkan' : 'dinonaktifkan';
        session()->flash('success', "Vendor [{$vendor->kode}] berhasil {$status}.");
    }
}
