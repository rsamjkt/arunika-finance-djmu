<?php

namespace App\Livewire\Akuntansi;

use App\Models\Cabang;
use App\Models\Jurnal;
use App\Services\JurnalService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

/**
 * Komponen Livewire full-page: Daftar Jurnal (PowerGrid).
 *
 * Fitur:
 * - Tabel PowerGrid dengan kolom: no_jurnal, tgl, cabang, deskripsi, total_debit, tipe, status
 * - Filter: cabang, tipe, periode (bulan/tahun), status
 * - Action: lihat detail, void (dengan modal konfirmasi)
 *
 * Middleware: permission:jurnal.view
 */
final class JurnalIndex extends PowerGridComponent
{
    /** Nama unik tabel PowerGrid */
    public string $tableName = 'jurnal-index';

    // ── State Modal Void ─────────────────────────────────────────────────
    public bool  $showModalVoid = false;
    public int   $voidJurnalId  = 0;
    public string $voidAlasan   = '';

    // ── State Modal Detail ───────────────────────────────────────────────
    public bool $showModalDetail = false;
    public int  $detailJurnalId  = 0;

    /**
     * Inisialisasi komponen.
     */
    public function mount(): void
    {
        if (! auth()->user()->can('jurnal.view')) {
            abort(403, 'Tidak ada izin untuk melihat jurnal.');
        }
    }

    /**
     * Konfigurasi header dan footer PowerGrid.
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
     * Sumber data: query builder Jurnal dengan eager load cabang.
     */
    public function datasource(): \Illuminate\Database\Eloquent\Builder
    {
        return Jurnal::with(['cabang', 'details'])
            ->withSum('details as total_debit', 'debit')
            ->orderByDesc('tgl')
            ->orderByDesc('no_jurnal');
    }

    /**
     * Definisi fields untuk PowerGrid.
     */
    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('no_jurnal')
            ->add('tgl_fmt', fn (Jurnal $j) => $j->tgl?->format('d/m/Y') ?? '-')
            ->add('cabang_nama', fn (Jurnal $j) => $j->cabang?->kode . ' - ' . $j->cabang?->nama)
            ->add('deskripsi')
            ->add('total_debit_fmt', fn (Jurnal $j) => 'Rp ' . number_format((float) ($j->total_debit ?? 0), 0, ',', '.'))
            ->add('tipe_badge', fn (Jurnal $j) => match ($j->tipe) {
                'umum'         => '<span class="badge bg-primary">Umum</span>',
                'penyesuaian'  => '<span class="badge bg-warning text-dark">Penyesuaian</span>',
                'penutup'      => '<span class="badge bg-danger">Penutup</span>',
                'pembuka'      => '<span class="badge bg-info text-dark">Pembuka</span>',
                'koreksi'      => '<span class="badge bg-secondary">Koreksi</span>',
                default        => '<span class="badge bg-light text-dark">' . $j->tipe . '</span>',
            })
            ->add('status_badge', fn (Jurnal $j) => $j->status === 'posted'
                ? '<span class="badge bg-success">Posted</span>'
                : '<span class="badge bg-danger">Void</span>')
            ->add('sumber_badge', fn (Jurnal $j) => $j->sumber === 'manual'
                ? '<span class="badge bg-light text-dark border">Manual</span>'
                : '<span class="badge bg-info text-white">Otomatis</span>');
    }

    /**
     * Definisi kolom yang ditampilkan.
     */
    public function columns(): array
    {
        return [
            Column::make('No. Jurnal', 'no_jurnal')
                ->sortable()
                ->searchable()
                ->bodyAttribute('class', 'fw-bold font-monospace text-nowrap'),

            Column::make('Tanggal', 'tgl_fmt', 'tgl')
                ->sortable()
                ->bodyAttribute('class', 'text-nowrap'),

            Column::make('Cabang', 'cabang_nama')
                ->sortable()
                ->searchable(),

            Column::make('Deskripsi', 'deskripsi')
                ->sortable()
                ->searchable(),

            Column::make('Total Debit', 'total_debit_fmt', 'total_debit')
                ->sortable()
                ->bodyAttribute('class', 'text-end font-monospace text-nowrap'),

            Column::make('Tipe', 'tipe_badge', 'tipe')
                ->sortable(),

            Column::make('Sumber', 'sumber_badge', 'sumber')
                ->sortable(),

            Column::make('Status', 'status_badge', 'status')
                ->sortable(),

            Column::action('Aksi'),
        ];
    }

    /**
     * Definisi filter panel.
     */
    public function filters(): array
    {
        $cabangOptions = Cabang::aktif()->orderBy('kode')->get(['id', 'kode', 'nama'])
            ->map(fn($c) => ['value' => $c->id, 'label' => $c->kode . ' - ' . $c->nama])
            ->all();

        return [
            Filter::select('cabang_id', 'cabang_id')
                ->dataSource($cabangOptions)
                ->optionValue('value')
                ->optionLabel('label'),

            Filter::select('tipe', 'tipe')
                ->dataSource([
                    ['value' => 'umum',        'label' => 'Umum'],
                    ['value' => 'penyesuaian', 'label' => 'Penyesuaian'],
                    ['value' => 'penutup',     'label' => 'Penutup'],
                    ['value' => 'pembuka',     'label' => 'Pembuka'],
                    ['value' => 'koreksi',     'label' => 'Koreksi'],
                ])
                ->optionValue('value')
                ->optionLabel('label'),

            Filter::select('status', 'status')
                ->dataSource([
                    ['value' => 'posted', 'label' => 'Posted'],
                    ['value' => 'void',   'label' => 'Void'],
                ])
                ->optionValue('value')
                ->optionLabel('label'),

            Filter::datepicker('tgl'),
        ];
    }

    /**
     * Tombol aksi per baris jurnal.
     */
    public function actions(Jurnal $row): array
    {
        $actions = [];

        // Tombol lihat detail — semua yang punya jurnal.view
        $actions[] = Button::add('lihat')
            ->slot('<i class="bi bi-eye"></i>')
            ->class('btn btn-sm btn-outline-info')
            ->tooltip('Lihat Detail Jurnal')
            ->dispatch('lihatDetail', ['id' => $row->id]);

        // Tombol void — hanya untuk posted, dan hanya yang punya jurnal.void
        if ($row->status === 'posted' && auth()->user()->can('jurnal.void')) {
            $actions[] = Button::add('void')
                ->slot('<i class="bi bi-x-circle"></i>')
                ->class('btn btn-sm btn-outline-danger')
                ->tooltip('Void / Batalkan Jurnal')
                ->dispatch('bukaBatalJurnal', ['id' => $row->id]);
        }

        return $actions;
    }

    // ── Event Listeners ──────────────────────────────────────────────────

    /**
     * Buka modal detail jurnal.
     */
    #[On('lihatDetail')]
    public function lihatDetail(int $id): void
    {
        $this->detailJurnalId  = $id;
        $this->showModalDetail = true;
    }

    /**
     * Buka modal konfirmasi void jurnal.
     */
    #[On('bukaBatalJurnal')]
    public function bukaBatalJurnal(int $id): void
    {
        $this->voidJurnalId  = $id;
        $this->voidAlasan    = '';
        $this->showModalVoid = true;
    }

    /**
     * Konfirmasi dan eksekusi void jurnal.
     */
    public function konfirmasiVoid(): void
    {
        if (! auth()->user()->can('jurnal.void')) {
            $this->addError('void', 'Tidak ada izin untuk void jurnal.');
            return;
        }

        $jurnal = Jurnal::find($this->voidJurnalId);
        if (! $jurnal) {
            $this->addError('void', 'Jurnal tidak ditemukan.');
            return;
        }

        try {
            $jurnalBalik = app(JurnalService::class)->void(
                $jurnal,
                $this->voidAlasan,
                auth()->id()
            );

            session()->flash('sukses', "Jurnal [{$jurnal->no_jurnal}] berhasil di-void. Jurnal balik: [{$jurnalBalik->no_jurnal}]");

            $this->showModalVoid = false;
            $this->voidJurnalId  = 0;
            $this->voidAlasan    = '';

            // Refresh tabel PowerGrid
            $this->dispatch('pg:eventRefresh-' . $this->tableName);

        } catch (\DomainException $e) {
            $this->addError('void', $e->getMessage());
        } catch (\Throwable $e) {
            $this->addError('void', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Tutup semua modal.
     */
    public function tutupModal(): void
    {
        $this->showModalVoid   = false;
        $this->showModalDetail = false;
        $this->voidJurnalId    = 0;
        $this->detailJurnalId  = 0;
        $this->voidAlasan      = '';
        $this->resetValidation();
    }

    /**
     * Computed: data detail jurnal untuk modal.
     */
    #[Computed]
    public function jurnalDetail(): ?Jurnal
    {
        if (! $this->detailJurnalId) {
            return null;
        }
        return Jurnal::with(['details.coa', 'cabang', 'user'])->find($this->detailJurnalId);
    }

    /**
     * Computed: data jurnal yang akan di-void.
     */
    #[Computed]
    public function jurnalVoid(): ?Jurnal
    {
        if (! $this->voidJurnalId) {
            return null;
        }
        return Jurnal::with('cabang')->find($this->voidJurnalId);
    }

    /**
     * Render view komponen.
     */
    public function render(): \Illuminate\View\View
    {
        return view('livewire.akuntansi.jurnal-index')
            ->layout('layouts.app', ['title' => 'Daftar Jurnal']);
    }
}
