<?php

namespace App\Livewire\Master;

use App\Models\Tarif;
use Livewire\Attributes\On;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

/**
 * Komponen Livewire PowerGrid: Daftar Tarif Tindakan.
 *
 * Menampilkan tabel tarif menggunakan PowerGrid dengan:
 * - Kolom: kode, nama, jenis, jaminan, cabang, tarif, berlaku_mulai, aktif
 * - Filter per jenis, jaminan, dan status aktif
 * - Action: edit, toggle aktif
 */
final class TarifIndex extends PowerGridComponent
{
    /**
     * Nama unik tabel PowerGrid.
     */
    public string $tableName = 'tarif-index';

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
     * Sumber data: semua tarif terurut jenis lalu kode.
     */
    public function datasource(): \Illuminate\Database\Eloquent\Builder
    {
        return Tarif::with(['cabang'])
            ->orderBy('jenis')
            ->orderBy('kode');
    }

    /**
     * Definisi fields PowerGrid.
     */
    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('kode')
            ->add('nama')
            ->add('jenis')
            ->add('jaminan')
            ->add('tarif')
            ->add('berlaku_mulai', fn (Tarif $row) => $row->berlaku_mulai?->format('d/m/Y') ?? '-')
            ->add('aktif')

            // Format rupiah
            ->add('tarif_fmt', fn (Tarif $row) => 'Rp ' . number_format((float) $row->tarif, 0, ',', '.'))

            // Badge aktif
            ->add('aktif_label', fn (Tarif $row) => $row->aktif
                ? '<span class="badge bg-success">Aktif</span>'
                : '<span class="badge bg-secondary">Nonaktif</span>')

            // Badge jenis
            ->add('jenis_label', fn (Tarif $row) => match ($row->jenis) {
                'Tindakan' => '<span class="badge bg-primary">Tindakan</span>',
                'Lab'      => '<span class="badge bg-info text-dark">Lab</span>',
                'Lainnya'  => '<span class="badge bg-secondary">Lainnya</span>',
                default    => e($row->jenis),
            })

            // Badge jaminan
            ->add('jaminan_label', fn (Tarif $row) => match ($row->jaminan) {
                'BPJS'     => '<span class="badge bg-success">BPJS</span>',
                'Swasta'   => '<span class="badge bg-warning text-dark">Swasta</span>',
                'Asuransi' => '<span class="badge" style="background:#6f42c1!important;color:#fff">Asuransi</span>',
                default    => e($row->jaminan),
            })

            // Nama cabang atau badge semua cabang
            ->add('cabang_nama', fn (Tarif $row) => $row->cabang
                ? '<span class="badge bg-light text-dark border">' . e($row->cabang->nama) . '</span>'
                : '<span class="badge bg-light text-muted border fst-italic">Semua Cabang</span>');
    }

    /**
     * Kolom yang ditampilkan di tabel.
     */
    public function columns(): array
    {
        return [
            Column::make('Kode', 'kode')
                ->sortable()
                ->searchable()
                ->bodyAttribute('class', 'fw-bold font-monospace'),

            Column::make('Nama Tarif', 'nama')
                ->sortable()
                ->searchable(),

            Column::make('Jenis', 'jenis_label', 'jenis')
                ->sortable(),

            Column::make('Jaminan', 'jaminan_label', 'jaminan')
                ->sortable(),

            Column::make('Cabang', 'cabang_nama'),

            Column::make('Tarif', 'tarif_fmt', 'tarif')
                ->sortable()
                ->bodyAttribute('class', 'text-end fw-semibold'),

            Column::make('Berlaku Mulai', 'berlaku_mulai')
                ->sortable(),

            Column::make('Status', 'aktif_label', 'aktif')
                ->sortable(),

            Column::action('Aksi'),
        ];
    }

    /**
     * Filter tersedia untuk tabel tarif.
     */
    public function filters(): array
    {
        return [
            Filter::select('jenis', 'jenis')
                ->dataSource([
                    ['value' => 'Tindakan', 'label' => 'Tindakan'],
                    ['value' => 'Lab',      'label' => 'Lab'],
                    ['value' => 'Lainnya',  'label' => 'Lainnya'],
                ])
                ->optionValue('value')
                ->optionLabel('label'),

            Filter::select('jaminan', 'jaminan')
                ->dataSource([
                    ['value' => 'BPJS',     'label' => 'BPJS'],
                    ['value' => 'Swasta',   'label' => 'Swasta'],
                    ['value' => 'Asuransi', 'label' => 'Asuransi'],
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
    public function actions(Tarif $row): array
    {
        $actions = [];

        if (auth()->user()->can('master.manage')) {
            $actions[] = Button::add('edit')
                ->slot('<i class="bi bi-pencil"></i>')
                ->class('btn btn-sm btn-outline-primary')
                ->tooltip('Edit Tarif')
                ->dispatch('editTarif', ['id' => $row->id]);

            $actions[] = Button::add('toggle-aktif')
                ->slot($row->aktif
                    ? '<i class="bi bi-toggle-on text-success"></i>'
                    : '<i class="bi bi-toggle-off text-secondary"></i>')
                ->class('btn btn-sm btn-outline-secondary')
                ->tooltip($row->aktif ? 'Nonaktifkan' : 'Aktifkan')
                ->dispatch('toggleAktifTarif', ['id' => $row->id]);
        }

        return $actions;
    }

    /**
     * Toggle status aktif tarif.
     *
     * @param  int  $id  ID tarif
     */
    #[On('toggleAktifTarif')]
    public function toggleAktifTarif(int $id): void
    {
        if (! auth()->user()->can('master.manage')) {
            $this->dispatch('notify', type: 'error', message: 'Tidak ada izin untuk mengubah status tarif.');
            return;
        }

        $tarif = Tarif::findOrFail($id);
        $tarif->update(['aktif' => ! $tarif->aktif]);

        $status = $tarif->fresh()->aktif ? 'diaktifkan' : 'dinonaktifkan';
        session()->flash('success', "Tarif [{$tarif->kode}] {$tarif->nama} berhasil {$status}.");
    }
}
