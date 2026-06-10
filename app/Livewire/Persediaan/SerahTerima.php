<?php

namespace App\Livewire\Persediaan;

use App\Models\Cabang;
use App\Models\StokMutasi;
use App\Services\StokService;
use Livewire\Attributes\Computed;
use Livewire\Component;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

/**
 * Komponen Livewire full-page: Serah-Terima Transfer Stok (PowerGrid).
 *
 * Menampilkan daftar mutasi stok berstatus in_transit yang menunggu konfirmasi
 * penerimaan di cabang tujuan. Petugas cabang tujuan mengisi qty_diterima
 * dan tanggal terima, lalu submit untuk:
 * - Mengubah status mutasi: in_transit → diterima
 * - Menambah stok cabang tujuan
 * - Memposting jurnal J-25 (dan J-26 bila ada selisih)
 *
 * Middleware: permission:persediaan.serah_terima
 */
final class SerahTerima extends PowerGridComponent
{
    /** Nama unik tabel PowerGrid. */
    public string $tableName = 'serah-terima';

    // ── State Modal Konfirmasi ────────────────────────────────────────────
    public bool   $showModal      = false;
    public int    $mutasiId       = 0;
    public float  $qtyDiterima    = 0;
    public string $tglTerima      = '';
    public string $keteranganTerima = '';

    // ── State Pesan ───────────────────────────────────────────────────────
    public ?string $pesanSukses = null;
    public ?string $pesanError  = null;

    /**
     * Inisialisasi komponen.
     */
    public function mount(): void
    {
        if (! auth()->user()->can('persediaan.serah_terima')) {
            abort(403, 'Tidak ada izin untuk melakukan serah-terima stok.');
        }

        $this->tglTerima = now()->toDateString();
    }

    /**
     * Definisi datasource PowerGrid — hanya mutasi in_transit.
     */
    public function datasource()
    {
        return StokMutasi::query()
            ->with(['barang', 'cabangAsal', 'cabangTujuan'])
            ->join('arunika_barang as b', 'b.id', '=', 'arunika_stok_mutasi.barang_id')
            ->join('arunika_cabang as ca', 'ca.id', '=', 'arunika_stok_mutasi.cabang_asal_id')
            ->join('arunika_cabang as ct', 'ct.id', '=', 'arunika_stok_mutasi.cabang_tujuan_id')
            ->where('arunika_stok_mutasi.status', 'in_transit')
            ->select([
                'arunika_stok_mutasi.*',
                'b.nama as barang_nama',
                'b.satuan',
                'ca.nama as asal_nama',
                'ct.nama as tujuan_nama',
            ]);
    }

    /**
     * Konfigurasi PowerGrid.
     */
    public function setUp(): array
    {
        return [
            PowerGrid::header()
                ->showSearchInput()
                ->includeViewOnTop('persediaan.serah-terima-header'),

            PowerGrid::footer()
                ->showPerPage()
                ->showRecordCount()
                ->includeViewOnBottom('persediaan.serah-terima-modal'),
        ];
    }

    /**
     * Definisi field PowerGrid.
     */
    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('no_mutasi')
            ->add('barang_nama')
            ->add('satuan')
            ->add('asal_nama')
            ->add('tujuan_nama')
            ->add('qty')
            ->add('nilai')
            ->add('tgl_kirim', fn ($row) => \Carbon\Carbon::parse($row->tgl_kirim)->format('d/m/Y'))
            ->add('keterangan');
    }

    /**
     * Definisi kolom tabel.
     */
    public function columns(): array
    {
        return [
            Column::make('No. Mutasi', 'no_mutasi')
                ->sortable()
                ->searchable(),

            Column::make('Barang', 'barang_nama')
                ->sortable()
                ->searchable(),

            Column::make('Satuan', 'satuan'),

            Column::make('Dari Cabang', 'asal_nama')
                ->sortable()
                ->searchable(),

            Column::make('Ke Cabang', 'tujuan_nama')
                ->sortable()
                ->searchable(),

            Column::make('Qty Kirim', 'qty')
                ->bodyAttribute('class', 'text-end fw-semibold'),

            Column::make('Nilai (Rp)', 'nilai')
                ->bodyAttribute('class', 'text-end'),

            Column::make('Tgl Kirim', 'tgl_kirim')
                ->sortable(),

            Column::make('Keterangan', 'keterangan'),

            Column::action('Aksi'),
        ];
    }

    /**
     * Definisi tombol aksi per baris.
     */
    public function actions(StokMutasi $row): array
    {
        return [
            Button::add('konfirmasi')
                ->slot('<i class="bi bi-check2-circle me-1"></i>Konfirmasi Terima')
                ->class('btn btn-success btn-sm')
                ->dispatch('bukaModalKonfirmasi', ['mutasiId' => $row->id, 'qtyKirim' => $row->qty]),
        ];
    }

    /**
     * Definisi filter kolom.
     */
    public function filters(): array
    {
        return [
            Filter::select('tujuan_nama', 'arunika_stok_mutasi.cabang_tujuan_id')
                ->dataSource(Cabang::where('aktif', true)->orderBy('nama')->get())
                ->optionLabel('nama')
                ->optionValue('id'),

            Filter::select('asal_nama', 'arunika_stok_mutasi.cabang_asal_id')
                ->dataSource(Cabang::where('aktif', true)->orderBy('nama')->get())
                ->optionLabel('nama')
                ->optionValue('id'),
        ];
    }

    // ──────────────────────────────────────────────────────────────────────
    // Event Listener: Buka Modal Konfirmasi
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Terima event dari tombol aksi PowerGrid untuk membuka modal konfirmasi.
     */
    public function bukaModalKonfirmasi(int $mutasiId, float $qtyKirim): void
    {
        $this->mutasiId    = $mutasiId;
        $this->qtyDiterima = $qtyKirim;   // default: terima penuh
        $this->showModal   = true;
        $this->pesanError  = null;
    }

    /**
     * Tutup modal konfirmasi dan reset state.
     */
    public function tutupModal(): void
    {
        $this->showModal        = false;
        $this->mutasiId         = 0;
        $this->qtyDiterima      = 0;
        $this->keteranganTerima = '';
        $this->pesanError       = null;
    }

    // ──────────────────────────────────────────────────────────────────────
    // Action: Konfirmasi Penerimaan
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Proses konfirmasi serah-terima.
     * Panggil StokService::terimaTransfer() lalu refresh tabel.
     */
    public function konfirmasiTerima(StokService $stokService): void
    {
        // Validasi input form
        $this->validate([
            'qtyDiterima' => ['required', 'numeric', 'min:0.01'],
            'tglTerima'   => ['required', 'date'],
        ], [
            'qtyDiterima.required' => 'Kuantitas diterima wajib diisi.',
            'qtyDiterima.min'      => 'Kuantitas diterima harus lebih dari 0.',
            'tglTerima.required'   => 'Tanggal terima wajib diisi.',
        ]);

        $mutasi = StokMutasi::find($this->mutasiId);

        if (! $mutasi) {
            $this->pesanError = 'Data mutasi tidak ditemukan.';
            return;
        }

        if ((float) $this->qtyDiterima > (float) $mutasi->qty) {
            $this->addError('qtyDiterima',
                "Qty diterima ({$this->qtyDiterima}) tidak boleh melebihi qty kirim ({$mutasi->qty}).");
            return;
        }

        try {
            $hasil = $stokService->terimaTransfer(
                mutasi:       $mutasi,
                qtyDiterima:  (float) $this->qtyDiterima,
                refData:      [
                    'tgl_terima' => $this->tglTerima,
                    'keterangan' => $this->keteranganTerima,
                ]
            );

            $namaBarang = $mutasi->barang?->nama ?? '-';
            $this->pesanSukses = "Serah-terima berhasil! {$namaBarang} × {$this->qtyDiterima} sudah diterima. "
                . "No. Mutasi: {$mutasi->no_mutasi}";

            $this->tutupModal();

            // Refresh tabel PowerGrid
            $this->dispatch('pg:eventRefresh-' . $this->tableName);

        } catch (\DomainException $e) {
            $this->pesanError = $e->getMessage();
        } catch (\Throwable $e) {
            $this->pesanError = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }

    public function render(): \Illuminate\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
    {
        return parent::render()->layout('layouts.app', ['title' => 'Serah-Terima Transfer Stok']);
    }
}
