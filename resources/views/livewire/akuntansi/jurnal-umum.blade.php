<div>

    {{-- ── Header Halaman ─────────────────────────────────────────────────── --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-journal-plus text-primary me-2"></i>Input Jurnal Umum
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('akuntansi.jurnal') }}">Daftar Jurnal</a></li>
                    <li class="breadcrumb-item active">Input Jurnal</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('akuntansi.jurnal') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>

    {{-- ── Flash Message ────────────────────────────────────────────────────── --}}
    @if(session('sukses'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('sukses') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ── Error Jurnal (bisnis) ───────────────────────────────────────────── --}}
    @error('jurnal')
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $message }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @enderror

    {{-- ── Form Jurnal ──────────────────────────────────────────────────────── --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            {{-- Header Form --------------------------------------------------- --}}
            <div class="row g-3 mb-4">
                {{-- Tanggal --}}
                <div class="col-md-3">
                    <label class="form-label fw-semibold">
                        Tanggal <span class="text-danger">*</span>
                    </label>
                    <input type="date"
                        class="form-control @error('tgl') is-invalid @enderror"
                        wire:model.blur="tgl"
                        max="{{ now()->toDateString() }}">
                    @error('tgl')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Cabang --}}
                <div class="col-md-3">
                    <label class="form-label fw-semibold">
                        Cabang <span class="text-danger">*</span>
                    </label>
                    <select class="form-select @error('cabangId') is-invalid @enderror"
                        wire:model.live="cabangId">
                        <option value="">-- Pilih Cabang --</option>
                        @foreach($this->daftarCabang as $cab)
                            <option value="{{ $cab->id }}">{{ $cab->kode }} — {{ $cab->nama }}</option>
                        @endforeach
                    </select>
                    @error('cabangId')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Deskripsi --}}
                <div class="col-md-6">
                    <label class="form-label fw-semibold">
                        Deskripsi / Keterangan <span class="text-danger">*</span>
                    </label>
                    <input type="text"
                        class="form-control @error('deskripsi') is-invalid @enderror"
                        wire:model.blur="deskripsi"
                        placeholder="Keterangan transaksi jurnal ini...">
                    @error('deskripsi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            {{-- Divider --}}
            <hr class="my-3">

            {{-- Grid Detail Jurnal -------------------------------------------- --}}
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-table me-1 text-muted"></i>Baris Debit / Kredit
                </h6>
                <button type="button" class="btn btn-sm btn-outline-primary" wire:click="tambahBaris">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Baris
                </button>
            </div>

            @error('baris')
                <div class="alert alert-warning py-2 mb-3">
                    <i class="bi bi-exclamation-circle me-1"></i>{{ $message }}
                </div>
            @enderror

            {{-- Tabel baris jurnal (responsive) --}}
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:3%">#</th>
                            <th style="width:30%">Akun (COA) <span class="text-danger">*</span></th>
                            <th style="width:22%" class="text-end">Debit (Rp)</th>
                            <th style="width:22%" class="text-end">Kredit (Rp)</th>
                            <th>Keterangan Baris</th>
                            <th style="width:5%"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($baris as $i => $row)
                            <tr wire:key="baris-{{ $i }}">
                                {{-- Nomor baris --}}
                                <td class="text-center text-muted small fw-semibold">{{ $i + 1 }}</td>

                                {{-- Pilih COA --}}
                                <td>
                                    <select class="form-select form-select-sm"
                                        wire:model.blur="baris.{{ $i }}.coa_id">
                                        <option value="">-- Pilih Akun --</option>
                                        @foreach($this->daftarCoa as $coa)
                                            <option value="{{ $coa->id }}">
                                                {{ $coa->kode_akun }} — {{ $coa->nama_akun }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>

                                {{-- Input Debit --}}
                                <td>
                                    <input type="text"
                                        class="form-control form-control-sm text-end font-monospace rupiah-input"
                                        wire:model.blur="baris.{{ $i }}.debit"
                                        placeholder="0"
                                        inputmode="numeric"
                                        data-type="debit">
                                </td>

                                {{-- Input Kredit --}}
                                <td>
                                    <input type="text"
                                        class="form-control form-control-sm text-end font-monospace rupiah-input"
                                        wire:model.blur="baris.{{ $i }}.kredit"
                                        placeholder="0"
                                        inputmode="numeric"
                                        data-type="kredit">
                                </td>

                                {{-- Memo baris --}}
                                <td>
                                    <input type="text"
                                        class="form-control form-control-sm"
                                        wire:model.blur="baris.{{ $i }}.memo"
                                        placeholder="Keterangan opsional...">
                                </td>

                                {{-- Tombol hapus baris --}}
                                <td class="text-center">
                                    <button type="button"
                                        class="btn btn-sm btn-outline-danger"
                                        wire:click="hapusBaris({{ $i }})"
                                        title="Hapus baris ini">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>

                    {{-- Footer: Total Debit & Kredit ──────────────────────────── --}}
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="2" class="text-end">TOTAL</td>
                            <td class="text-end font-monospace">
                                {{ 'Rp ' . number_format($this->totalDebit, 0, ',', '.') }}
                            </td>
                            <td class="text-end font-monospace">
                                {{ 'Rp ' . number_format($this->totalKredit, 0, ',', '.') }}
                            </td>
                            <td colspan="2">
                                {{-- Indikator balance ──────────────────────── --}}
                                @if($this->totalDebit > 0 || $this->totalKredit > 0)
                                    @if($this->isBalance)
                                        <span class="badge bg-success fs-6 px-3 py-2">
                                            <i class="bi bi-check-circle me-1"></i>BALANCE
                                        </span>
                                    @else
                                        <span class="badge bg-danger fs-6 px-3 py-2">
                                            <i class="bi bi-x-circle me-1"></i>
                                            SELISIH Rp {{ number_format(abs($this->selisih), 0, ',', '.') }}
                                        </span>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- Tombol Submit ──────────────────────────────────────────────── --}}
            <div class="d-flex align-items-center justify-content-end gap-3 mt-4">
                {{-- Info balance --}}
                @if($this->isBalance)
                    <span class="text-success small">
                        <i class="bi bi-check-circle-fill me-1"></i>Jurnal siap diposting
                    </span>
                @elseif($this->totalDebit > 0 || $this->totalKredit > 0)
                    <span class="text-danger small">
                        <i class="bi bi-exclamation-circle-fill me-1"></i>
                        Jurnal belum balance — tidak bisa diposting
                    </span>
                @endif

                <button type="button"
                    class="btn btn-outline-secondary"
                    wire:click="resetForm"
                    wire:loading.attr="disabled">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                </button>

                <button type="button"
                    class="btn btn-primary px-4"
                    wire:click="simpan"
                    wire:loading.attr="disabled"
                    wire:target="simpan"
                    @if(!$this->isBalance) disabled @endif>
                    <span wire:loading.remove wire:target="simpan">
                        <i class="bi bi-send-fill me-1"></i>Posting Jurnal
                    </span>
                    <span wire:loading wire:target="simpan">
                        <span class="spinner-border spinner-border-sm me-1"></span>Memproses...
                    </span>
                </button>
            </div>

        </div>{{-- /card-body --}}
    </div>{{-- /card --}}
</x-app-layout>

{{-- ── JavaScript: Format Rupiah ─────────────────────────────────────────────── --}}
@push('scripts')
<script>
/**
 * Format angka ke format rupiah (titik sebagai pemisah ribuan).
 * @param {string|number} nilai
 * @returns {string}
 */
function formatRupiah(nilai) {
    let bersih = String(nilai).replace(/[^0-9]/g, '');
    if (!bersih) return '';
    return parseInt(bersih, 10).toLocaleString('id-ID');
}

/**
 * Parse string rupiah kembali ke angka (hapus titik pemisah).
 * @param {string} nilai
 * @returns {number}
 */
function parseRupiah(nilai) {
    return parseFloat(String(nilai).replace(/\./g, '').replace(',', '.')) || 0;
}

/**
 * Inisialisasi format rupiah untuk semua input.rupiah-input.
 */
function initRupiahInputs() {
    document.querySelectorAll('.rupiah-input').forEach(input => {
        // Format saat halaman dimuat
        if (input.value) {
            input.value = formatRupiah(input.value);
        }

        // Format saat user mengetik
        input.addEventListener('input', function () {
            let pos = this.selectionStart;
            let rawLen = this.value.length;
            this.value = formatRupiah(this.value);
            let newLen = this.value.length;
            pos = pos + (newLen - rawLen);
            this.setSelectionRange(pos, pos);
        });

        // Saat focus: pilih semua teks
        input.addEventListener('focus', function () {
            this.select();
        });
    });
}

// Inisialisasi awal
document.addEventListener('DOMContentLoaded', initRupiahInputs);

// Re-inisialisasi setelah Livewire update (morphdom bisa mengganti DOM)
document.addEventListener('livewire:navigated', initRupiahInputs);
Livewire.hook('morph.updated', ({ el }) => {
    if (el.classList && el.classList.contains('rupiah-input')) {
        if (el.value) el.value = formatRupiah(el.value);
    }
});
</script>
@endpush
</div>
