<?php

namespace App\Livewire\Persediaan;

use App\Models\Barang;
use App\Models\Cabang;
use App\Models\Stok;
use Livewire\Attributes\Computed;
use Livewire\Component;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

/**
 * Komponen Livewire full-page: Saldo Stok Per Cabang (PowerGrid).
 *
 * Menampilkan saldo stok semua barang per cabang dengan:
 * - Filter: cabang, kategori barang, stok di bawah minimum (alert merah)
 * - Highlight baris bila qty <= min_stok
 * - Nilai total stok (qty × nilai_rata2)
 *
 * Middleware: permission:persediaan.view
 */
final class StokIndex extends PowerGridComponent
{
    /** Nama unik tabel PowerGrid. */
    public string $tableName = 'stok-index';

    // ── State Filter ─────────────────────────────────────────────────────
    public int|string $filterCabang    = '';
    public string     $filterKategori  = '';
    public bool       $filterMinStok   = false;

    /**
     * Inisialisasi komponen.
     */
    public function mount(): void
    {
        if (! auth()->user()->can('persediaan.view')) {
            abort(403, 'Tidak ada izin untuk melihat persediaan.');
        }
    }

    /**
     * Definisi datasource PowerGrid.
     */
    public function datasource()
    {
        $query = Stok::query()
            ->with(['barang', 'cabang'])
            ->join('arunika_barang as b', 'b.id', '=', 'arunika_stok.barang_id')
            ->join('arunika_cabang as c', 'c.id', '=', 'arunika_stok.cabang_id')
            ->select([
                'arunika_stok.*',
                'b.nama as barang_nama',
                'b.kode as barang_kode',
                'b.satuan',
                'b.kategori',
                'b.min_stok',
                'c.nama as cabang_nama',
            ]);

        // Filter cabang
        if ($this->filterCabang !== '') {
            $query->where('arunika_stok.cabang_id', $this->filterCabang);
        }

        // Filter kategori barang
        if ($this->filterKategori !== '') {
            $query->where('b.kategori', $this->filterKategori);
        }

        // Filter stok di bawah minimum
        if ($this->filterMinStok) {
            $query->whereRaw('arunika_stok.qty <= b.min_stok');
        }

        return $query;
    }

    /**
     * Konfigurasi PowerGrid: header dan export.
     */
    public function setUp(): array
    {
        return [
            PowerGrid::header()
                ->showSearchInput()
                ->showToggleColumns()
                ->includeViewOnTop('persediaan.stok-header'),

            PowerGrid::footer()
                ->showPerPage()
                ->showRecordCount(),

            PowerGrid::exportable('laporan_stok_' . now()->format('YmdHis'))
                ->striped()
                ->type(\PowerComponents\LivewirePowerGrid\Exportable::TYPE_XLS,
                       \PowerComponents\LivewirePowerGrid\Exportable::TYPE_CSV),
        ];
    }

    /**
     * Definisi field yang tersedia dari datasource.
     */
    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('barang_kode')
            ->add('barang_nama')
            ->add('satuan')
            ->add('kategori')
            ->add('cabang_nama')
            ->add('qty')
            ->add('nilai_rata2')
            ->add('nilai_total', fn ($row) => (float) $row->qty * (float) $row->nilai_rata2)
            ->add('min_stok')
            ->add('status_stok', function ($row) {
                // Tandai merah bila stok di bawah minimum
                $qty   = (float) $row->qty;
                $min   = (float) $row->min_stok;
                return $qty <= $min ? 'Perlu Reorder' : 'Normal';
            });
    }

    /**
     * Definisi kolom yang ditampilkan di tabel.
     */
    public function columns(): array
    {
        return [
            Column::make('Kode', 'barang_kode')
                ->sortable()
                ->searchable(),

            Column::make('Nama Barang', 'barang_nama')
                ->sortable()
                ->searchable(),

            Column::make('Satuan', 'satuan')
                ->sortable(),

            Column::make('Kategori', 'kategori')
                ->sortable(),

            Column::make('Cabang', 'cabang_nama')
                ->sortable()
                ->searchable(),

            Column::make('Stok', 'qty')
                ->sortable()
                ->bodyAttribute('class', 'text-end fw-semibold'),

            Column::make('Min Stok', 'min_stok')
                ->sortable()
                ->bodyAttribute('class', 'text-end text-muted'),

            Column::make('Nilai Rata-2 (Rp)', 'nilai_rata2')
                ->sortable()
                ->bodyAttribute('class', 'text-end'),

            Column::make('Nilai Total (Rp)', 'nilai_total')
                ->bodyAttribute('class', 'text-end fw-semibold'),

            Column::make('Status', 'status_stok')
                ->bodyAttribute('class', 'text-center'),
        ];
    }

    /**
     * Definisi filter kolom.
     */
    public function filters(): array
    {
        return [
            Filter::select('cabang_nama', 'arunika_stok.cabang_id')
                ->dataSource(Cabang::where('aktif', true)->orderBy('nama')->get())
                ->optionLabel('nama')
                ->optionValue('id'),

            Filter::select('kategori', 'b.kategori')
                ->dataSource(collect([
                    ['id' => 'Obat',       'label' => 'Obat-obatan'],
                    ['id' => 'BMHP',       'label' => 'BMHP'],
                    ['id' => 'Consumable', 'label' => 'Consumable'],
                    ['id' => 'Lab',        'label' => 'Bahan Lab'],
                ]))
                ->optionLabel('label')
                ->optionValue('id'),
        ];
    }

    /**
     * Daftar cabang untuk dropdown filter di view.
     */
    #[Computed]
    public function listCabang(): \Illuminate\Database\Eloquent\Collection
    {
        return Cabang::where('aktif', true)->orderBy('nama')->get();
    }

    /**
     * Toggle filter stok di bawah minimum.
     */
    public function toggleFilterMinStok(): void
    {
        $this->filterMinStok = ! $this->filterMinStok;
    }

    public function render(): \Illuminate\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
    {
        return parent::render()->layout('layouts.app', ['title' => 'Saldo Stok Persediaan']);
    }
}
