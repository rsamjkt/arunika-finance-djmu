<?php

namespace App\Livewire\Master;

use App\Models\Coa;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

/**
 * Komponen Livewire PowerGrid: Bagan Akun (COA).
 *
 * Menampilkan daftar Chart of Accounts dengan:
 * - Kolom: kode_akun, nama_akun, tipe, saldo_normal, aktif
 * - Filter per tipe COA dan status aktif
 * - Hierarki parent ditampilkan via indentasi
 */
final class CoaIndex extends PowerGridComponent
{
    /**
     * Nama unik tabel PowerGrid.
     */
    public string $tableName = 'coa-index';

    /**
     * Inisialisasi konfigurasi PowerGrid.
     */
    public function setUp(): array
    {
        return [
            PowerGrid::header()
                ->showSearchInput()
                ->showToggleColumns(),

            PowerGrid::footer()
                ->showPerPage(perPage: 20)
                ->showRecordCount(),
        ];
    }

    /**
     * Sumber data: semua COA terurut kode.
     */
    public function datasource(): \Illuminate\Database\Eloquent\Builder
    {
        return Coa::query()
            ->orderBy('kode_akun');
    }

    /**
     * Definisi fields PowerGrid.
     */
    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('kode_akun')
            ->add('nama_akun')
            ->add('nama_akun_indented', fn (Coa $c) => str_repeat('&nbsp;&nbsp;&nbsp;', max(0, $c->level - 1)) .
                ($c->level === 1 ? '<strong>' . e($c->nama_akun) . '</strong>' :
                ($c->level === 2 ? '<span class="text-primary fw-semibold">' . e($c->nama_akun) . '</span>' :
                e($c->nama_akun))))
            ->add('tipe')
            ->add('tipe_label', fn (Coa $c) => match ($c->tipe) {
                'Aset'           => '<span class="badge" style="background:#0d6efd">Aset</span>',
                'Kewajiban'      => '<span class="badge bg-danger">Kewajiban</span>',
                'Modal'          => '<span class="badge bg-success">Modal</span>',
                'Pendapatan'     => '<span class="badge bg-info text-dark">Pendapatan</span>',
                'HPP'            => '<span class="badge" style="background:#6f42c1">HPP</span>',
                'Beban'          => '<span class="badge bg-warning text-dark">Beban</span>',
                'NonOperasional' => '<span class="badge bg-secondary">Non-Operasional</span>',
                default          => $c->tipe,
            })
            ->add('saldo_normal')
            ->add('saldo_normal_label', fn (Coa $c) => $c->saldo_normal === 'D'
                ? '<span class="badge bg-primary">Debit</span>'
                : '<span class="badge bg-danger">Kredit</span>')
            ->add('is_kontra')
            ->add('is_kontra_label', fn (Coa $c) => $c->is_kontra
                ? '<span class="badge bg-warning text-dark">Kontra</span>'
                : '')
            ->add('aktif')
            ->add('aktif_label', fn (Coa $c) => $c->aktif
                ? '<span class="badge bg-success">Aktif</span>'
                : '<span class="badge bg-secondary">Nonaktif</span>');
    }

    /**
     * Kolom yang ditampilkan di tabel.
     */
    public function columns(): array
    {
        return [
            Column::make('Kode', 'kode_akun')
                ->sortable()
                ->searchable()
                ->bodyAttribute('class', 'fw-bold font-monospace'),

            Column::make('Nama Akun', 'nama_akun_indented', 'nama_akun')
                ->sortable()
                ->searchable()
                ->bodyAttribute('class', 'text-nowrap'),

            Column::make('Tipe', 'tipe_label', 'tipe')
                ->sortable(),

            Column::make('Saldo Normal', 'saldo_normal_label', 'saldo_normal')
                ->sortable(),

            Column::make('Kontra?', 'is_kontra_label', 'is_kontra'),

            Column::make('Status', 'aktif_label', 'aktif')
                ->sortable(),

            Column::action('Aksi'),
        ];
    }

    /**
     * Filter tersedia untuk tabel COA.
     */
    public function filters(): array
    {
        return [
            Filter::select('tipe', 'tipe')
                ->dataSource([
                    ['value' => 'Aset',           'label' => 'Aset'],
                    ['value' => 'Kewajiban',       'label' => 'Kewajiban'],
                    ['value' => 'Modal',           'label' => 'Modal'],
                    ['value' => 'Pendapatan',      'label' => 'Pendapatan'],
                    ['value' => 'HPP',             'label' => 'HPP'],
                    ['value' => 'Beban',           'label' => 'Beban'],
                    ['value' => 'NonOperasional',  'label' => 'Non-Operasional'],
                ])
                ->optionValue('value')
                ->optionLabel('label'),

            Filter::boolean('aktif')
                ->label('Aktif', 'Nonaktif'),

            Filter::boolean('is_kontra')
                ->label('Ya', 'Tidak'),
        ];
    }

    /**
     * Tombol aksi per baris.
     */
    public function actions(Coa $row): array
    {
        $actions = [];

        if (auth()->user()->can('coa.manage')) {
            $actions[] = Button::add('edit')
                ->slot('<i class="bi bi-pencil"></i>')
                ->class('btn btn-sm btn-outline-primary')
                ->tooltip('Edit Akun')
                ->dispatch('editCoa', ['id' => $row->id]);

            $actions[] = Button::add('toggle-aktif')
                ->slot($row->aktif
                    ? '<i class="bi bi-toggle-on text-success"></i>'
                    : '<i class="bi bi-toggle-off text-secondary"></i>')
                ->class('btn btn-sm btn-outline-secondary')
                ->tooltip($row->aktif ? 'Nonaktifkan' : 'Aktifkan')
                ->dispatch('toggleCoaAktif', ['id' => $row->id]);
        }

        return $actions;
    }

    /**
     * Toggle status aktif COA.
     */
    #[\Livewire\Attributes\On('toggleCoaAktif')]
    public function toggleCoaAktif(int $id): void
    {
        if (! auth()->user()->can('coa.manage')) {
            return;
        }

        $coa = Coa::findOrFail($id);
        $coa->update(['aktif' => ! $coa->aktif]);

        $status = $coa->fresh()->aktif ? 'diaktifkan' : 'dinonaktifkan';
        session()->flash('success', "Akun [{$coa->kode_akun}] {$coa->nama_akun} berhasil {$status}.");
    }
}
