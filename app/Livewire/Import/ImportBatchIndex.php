<?php

namespace App\Livewire\Import;

use App\Models\Cabang;
use App\Models\ImportBatch;
use App\Models\ImportStaging;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Komponen Livewire: Upload Excel, validasi, dan posting import batch.
 *
 * Alur: Upload → Validasi (staging) → Posting
 */
class ImportBatchIndex extends Component
{
    use WithFileUploads;

    // ── Form upload ─────────────────────────────────────────────────────
    public $file;
    public int    $cabangId   = 0;
    public string $jenis      = '';
    public string $periode    = '';

    // ── State ───────────────────────────────────────────────────────────
    public ?int   $batchId    = null;
    public string $tab        = 'daftar';   // daftar|upload

    public function mount(): void
    {
        if (! auth()->user()->can('import.view')) {
            abort(403, 'Tidak ada izin mengakses import.');
        }

        $this->periode = date('Y-m');
    }

    public function upload(): void
    {
        if (! auth()->user()->can('import.upload')) {
            session()->flash('error', 'Tidak ada izin upload.');
            return;
        }

        $this->validate([
            'file'      => 'required|file|mimes:xlsx,xls,csv|max:10240',
            'cabangId'  => 'required|exists:arunika_cabang,id',
            'jenis'     => 'required|in:kasir_harian,pemakaian_obat,mutasi_persediaan,stok_awal,pembelian,ringkasan_keuangan',
            'periode'   => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        try {
            $namaFile = $this->file->getClientOriginalName();
            $isi      = file_get_contents($this->file->getRealPath());
            $hash     = hash('sha256', $isi);

            DB::transaction(function () use ($namaFile, $hash) {
                // Cek duplikat (idempoten)
                $existing = ImportBatch::where([
                    'cabang_id'  => $this->cabangId,
                    'jenis'      => $this->jenis,
                    'periode'    => $this->periode,
                    'file_hash'  => $hash,
                ])->first();

                if ($existing) {
                    session()->flash('warning', "File ini sudah pernah diupload (Batch: {$existing->no_batch}). Proses dibatalkan.");
                    return;
                }

                $noBatch = ImportBatch::generateNoBatch($this->periode);

                $batch = ImportBatch::create([
                    'no_batch'  => $noBatch,
                    'cabang_id' => $this->cabangId,
                    'jenis'     => $this->jenis,
                    'periode'   => $this->periode,
                    'nama_file' => $namaFile,
                    'file_hash' => $hash,
                    'status'    => 'draft',
                    'user_id'   => auth()->id(),
                ]);

                $this->batchId = $batch->id;
                $this->tab     = 'daftar';

                session()->flash('ok', "File berhasil diupload. Batch: {$noBatch}. Silakan validasi.");
            });
        } catch (\Throwable $e) {
            session()->flash('error', 'Upload gagal: ' . $e->getMessage());
        }

        $this->reset(['file']);
    }

    public function render()
    {
        $batches = ImportBatch::with('cabang')
            ->when(auth()->user()->cannot('import.lihat_semua'), fn ($q) => $q->where('user_id', auth()->id()))
            ->orderByDesc('created_at')
            ->paginate(15);

        $cabangList = Cabang::where('aktif', true)->orderBy('nama')->get();

        return view('livewire.import.import-batch-index', [
            'batches'    => $batches,
            'cabangList' => $cabangList,
        ])->layout('layouts.app', ['title' => 'Import Batch']);
    }
}
