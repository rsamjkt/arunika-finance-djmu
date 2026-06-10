<?php

namespace App\Livewire\Akuntansi;

use App\Models\Cabang;
use App\Models\Coa;
use App\Services\JurnalService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Komponen Livewire full-page: Form Input Jurnal Umum.
 *
 * Fitur:
 * - Form header: tgl, cabang_id, deskripsi
 * - Grid baris dinamis: coa_id (select2), debit, kredit, memo
 * - Live total debit/kredit + indikator balance (hijau/merah)
 * - Anti double-submit (flag $saving + wire:loading)
 * - Panggil JurnalService::posting() saat submit
 *
 * Middleware: permission:jurnal.create
 */
final class JurnalUmum extends Component
{
    // ── Header Jurnal ────────────────────────────────────────────────────
    #[Validate('required|date')]
    public string $tgl = '';

    #[Validate('required|exists:arunika_cabang,id')]
    public int|string $cabangId = '';

    #[Validate('required|min:5|max:500')]
    public string $deskripsi = '';

    // ── Baris Detail (Grid Dinamis) ──────────────────────────────────────
    /** Array baris jurnal, masing-masing: coa_id, debit, kredit, memo */
    public array $baris = [];

    // ── State UI ─────────────────────────────────────────────────────────
    /** Flag anti double-submit */
    public bool $saving = false;

    /**
     * Inisialisasi komponen.
     */
    public function mount(): void
    {
        // Cek permission
        if (! auth()->user()->can('jurnal.create')) {
            abort(403, 'Tidak ada izin untuk membuat jurnal.');
        }

        // Set tanggal default hari ini
        $this->tgl = now()->toDateString();

        // Set cabang default: cabang pertama aktif
        $cabangDefault = Cabang::aktif()->orderBy('kode')->first();
        if ($cabangDefault) {
            $this->cabangId = $cabangDefault->id;
        }

        // Mulai dengan 2 baris kosong
        $this->tambahBaris();
        $this->tambahBaris();
    }

    // ── Computed Properties (di-cache per request) ───────────────────────

    /**
     * Daftar cabang aktif untuk dropdown.
     */
    #[Computed]
    public function daftarCabang(): \Illuminate\Support\Collection
    {
        return Cabang::aktif()->orderBy('kode')->get(['id', 'kode', 'nama']);
    }

    /**
     * Daftar COA aktif untuk select baris jurnal.
     * Hanya level 3 (detail) yang bisa diposting.
     */
    #[Computed]
    public function daftarCoa(): \Illuminate\Support\Collection
    {
        return Coa::aktif()
            ->where('level', '>=', 3)
            ->orderBy('kode_akun')
            ->get(['id', 'kode_akun', 'nama_akun', 'saldo_normal']);
    }

    /**
     * Total debit dari semua baris.
     */
    #[Computed]
    public function totalDebit(): float
    {
        return round(
            collect($this->baris)->sum(fn($b) => (float) ($b['debit'] ?? 0)),
            2
        );
    }

    /**
     * Total kredit dari semua baris.
     */
    #[Computed]
    public function totalKredit(): float
    {
        return round(
            collect($this->baris)->sum(fn($b) => (float) ($b['kredit'] ?? 0)),
            2
        );
    }

    /**
     * Apakah jurnal sudah balance (Σdebit = Σkredit)?
     */
    #[Computed]
    public function isBalance(): bool
    {
        return $this->totalDebit > 0
            && $this->totalDebit === $this->totalKredit;
    }

    /**
     * Selisih debit - kredit untuk tampilan.
     */
    #[Computed]
    public function selisih(): float
    {
        return round($this->totalDebit - $this->totalKredit, 2);
    }

    // ── Aksi Grid Baris ──────────────────────────────────────────────────

    /**
     * Tambah baris kosong ke grid jurnal.
     */
    public function tambahBaris(): void
    {
        $this->baris[] = [
            'coa_id' => '',
            'debit'  => '',
            'kredit' => '',
            'memo'   => '',
        ];
    }

    /**
     * Hapus baris pada index tertentu.
     * Minimal 2 baris harus tersedia.
     */
    public function hapusBaris(int $index): void
    {
        if (count($this->baris) <= 2) {
            $this->addError('baris', 'Jurnal harus memiliki minimal 2 baris.');
            return;
        }

        unset($this->baris[$index]);
        $this->baris = array_values($this->baris);  // re-index
    }

    // ── Simpan Jurnal ────────────────────────────────────────────────────

    /**
     * Submit form — validasi dan posting jurnal via JurnalService.
     * Anti double-submit dengan flag $saving.
     */
    public function simpan(): void
    {
        // Cek permission
        if (! auth()->user()->can('jurnal.create')) {
            $this->addError('form', 'Tidak ada izin untuk membuat jurnal.');
            return;
        }

        // Anti double-submit
        if ($this->saving) {
            return;
        }

        // Validasi header
        $this->validate();

        // Validasi baris detail
        $this->validateBaris();

        $this->saving = true;

        try {
            // Siapkan array detail untuk JurnalService
            $details = collect($this->baris)
                ->filter(fn($b) => ! empty($b['coa_id']))  // hapus baris kosong
                ->map(fn($b) => [
                    'coa_id' => (int) $b['coa_id'],
                    'debit'  => $this->parseRupiah($b['debit'] ?? 0),
                    'kredit' => $this->parseRupiah($b['kredit'] ?? 0),
                    'memo'   => $b['memo'] ?? null,
                ])
                ->values()
                ->all();

            $header = [
                'tgl'       => $this->tgl,
                'cabang_id' => (int) $this->cabangId,
                'deskripsi' => $this->deskripsi,
                'tipe'      => 'umum',
                'sumber'    => 'manual',
                'ref_type'  => null,
                'ref_id'    => null,
            ];

            $jurnal = app(JurnalService::class)->posting($header, $details, auth()->id());

            // Notifikasi sukses
            session()->flash('sukses', "Jurnal [{$jurnal->no_jurnal}] berhasil diposting.");

            // Reset form
            $this->resetForm();

            // Dispatch event untuk refresh komponen lain
            $this->dispatch('jurnal-posted', noJurnal: $jurnal->no_jurnal);

        } catch (\DomainException $e) {
            // Error bisnis (tidak balance, periode Closed)
            $this->addError('jurnal', $e->getMessage());
        } catch (\InvalidArgumentException $e) {
            // Error validasi data
            $this->addError('jurnal', $e->getMessage());
        } catch (\Throwable $e) {
            $this->addError('jurnal', 'Terjadi kesalahan sistem: ' . $e->getMessage());
        } finally {
            $this->saving = false;
        }
    }

    /**
     * Render view komponen.
     */
    public function render(): \Illuminate\View\View
    {
        return view('livewire.akuntansi.jurnal-umum')
            ->layout('layouts.app', ['title' => 'Input Jurnal Umum']);
    }

    // ── Helper Private ───────────────────────────────────────────────────

    /**
     * Validasi baris detail jurnal.
     * Melempar InvalidArgumentException bila tidak valid agar simpan() berhenti.
     *
     * @throws \InvalidArgumentException
     */
    private function validateBaris(): void
    {
        $barisValid = collect($this->baris)->filter(fn($b) => ! empty($b['coa_id']));

        if ($barisValid->count() < 2) {
            $this->addError('baris', 'Jurnal harus memiliki minimal 2 baris yang terisi (COA dipilih).');
            throw new \InvalidArgumentException('Minimal 2 baris jurnal harus terisi.');
        }

        $adaError = false;
        foreach ($barisValid as $idx => $b) {
            $debit  = $this->parseRupiah($b['debit'] ?? 0);
            $kredit = $this->parseRupiah($b['kredit'] ?? 0);

            if ($debit <= 0 && $kredit <= 0) {
                $this->addError('baris.' . $idx, "Baris " . ($idx + 1) . ": isi salah satu debit atau kredit.");
                $adaError = true;
            }
        }

        if ($adaError) {
            throw new \InvalidArgumentException('Ada baris jurnal yang debit dan kredit-nya 0.');
        }
    }

    /**
     * Parse nilai rupiah dari string (hapus titik pemisah ribuan).
     */
    private function parseRupiah(mixed $nilai): float
    {
        if (is_numeric($nilai)) {
            return (float) $nilai;
        }
        // Hapus titik pemisah ribuan, ganti koma desimal ke titik
        $bersih = str_replace(['.', ','], ['', '.'], (string) $nilai);
        return (float) $bersih;
    }

    /**
     * Reset form ke kondisi awal (dapat dipanggil dari blade via wire:click).
     */
    public function resetForm(): void
    {
        $this->tgl       = now()->toDateString();
        $this->deskripsi = '';
        $this->baris     = [];
        $this->tambahBaris();
        $this->tambahBaris();
        $this->resetValidation();
    }
}
