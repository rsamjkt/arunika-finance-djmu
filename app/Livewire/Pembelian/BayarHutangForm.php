<?php

namespace App\Livewire\Pembelian;

use App\Models\AkunBank;
use App\Models\Hutang;
use App\Services\PembelianService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Komponen Livewire full-page: Form Pembayaran Hutang.
 */
final class BayarHutangForm extends Component
{
    public int $hutang_id = 0;

    #[Validate('required|exists:arunika_akun_bank,id')]
    public int|string $akun_bank_id = '';

    #[Validate('required|date')]
    public string $tgl = '';

    #[Validate('required|numeric|min:1')]
    public string $jumlah = '';

    #[Validate('numeric|min:0')]
    public string $pph23 = '0';

    public string $no_referensi = '';
    public bool   $saving       = false;

    public function mount(int $hutangId): void
    {
        if (! auth()->user()->can('hutang.bayar')) {
            abort(403, 'Tidak ada izin membayar hutang.');
        }

        $hutang            = Hutang::findOrFail($hutangId);
        $this->hutang_id   = $hutang->id;
        $this->jumlah      = (string) $hutang->sisa;
        $this->tgl         = now()->toDateString();
    }

    #[Computed]
    public function hutang(): Hutang
    {
        return Hutang::with(['vendor', 'invoice'])->findOrFail($this->hutang_id);
    }

    #[Computed]
    public function akunBankList(): \Illuminate\Database\Eloquent\Collection
    {
        return AkunBank::where('aktif', true)->orderBy('nama')->get(['id', 'nama', 'no_rekening']);
    }

    #[Computed]
    public function netBayar(): float
    {
        return max(0, (float) $this->jumlah - (float) $this->pph23);
    }

    public function simpan(): void
    {
        if ($this->saving) return;
        $this->validate();

        if ((float) $this->jumlah > (float) $this->hutang->sisa) {
            $this->addError('jumlah', 'Jumlah melebihi sisa hutang Rp ' . number_format($this->hutang->sisa, 0, ',', '.'));
            return;
        }

        $this->saving = true;
        try {
            $bayar = app(PembelianService::class)->bayarHutang(
                [
                    'hutang_id'     => $this->hutang_id,
                    'akun_bank_id'  => (int) $this->akun_bank_id,
                    'tgl'           => $this->tgl,
                    'jumlah'        => (float) $this->jumlah,
                    'pph23'         => (float) $this->pph23,
                    'no_referensi'  => $this->no_referensi ?: null,
                ],
                auth()->id()
            );

            session()->flash('ok', "Pembayaran {$bayar->no_bayar} berhasil disimpan.");
            $this->redirect(route('pembelian.hutang'));
        } catch (\Throwable $e) {
            $this->addError('umum', $e->getMessage());
        } finally {
            $this->saving = false;
        }
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.pembelian.bayar-hutang-form')->layout('layouts.app', ['title' => 'Bayar Hutang']);
    }
}
