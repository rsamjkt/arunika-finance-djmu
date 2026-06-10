<div>

    {{-- ── Header Halaman ─────────────────────────────────────────────────── --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-journal-text text-primary me-2"></i>Daftar Jurnal
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Daftar Jurnal</li>
                </ol>
            </nav>
        </div>

        @can('jurnal.create')
        <a href="{{ route('akuntansi.jurnal.buat') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>Input Jurnal Baru
        </a>
        @endcan
    </div>

    {{-- ── Flash Message ────────────────────────────────────────────────────── --}}
    @if(session('sukses'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('sukses') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ── Tabel PowerGrid (ini adalah full-page component, jadi langsung tampilkan tabel) --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            @include('livewire-powergrid::components.table')
        </div>
    </div>

    {{-- ── Modal: Detail Jurnal ─────────────────────────────────────────────── --}}
    @if($showModalDetail && $this->jurnalDetail)
    @php $jd = $this->jurnalDetail; @endphp
    <div class="modal fade show d-block" tabindex="-1" style="background:rgba(0,0,0,.5)" role="dialog">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-journal-text me-2 text-primary"></i>
                        Detail Jurnal: {{ $jd->no_jurnal }}
                    </h5>
                    <button type="button" class="btn-close" wire:click="tutupModal"></button>
                </div>
                <div class="modal-body">
                    {{-- Info header jurnal --}}
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="text-muted small">Tanggal</div>
                            <div class="fw-semibold">{{ $jd->tgl?->format('d/m/Y') }}</div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted small">Cabang</div>
                            <div class="fw-semibold">{{ $jd->cabang?->kode }} — {{ $jd->cabang?->nama }}</div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted small">Status</div>
                            <div>
                                @if($jd->status === 'posted')
                                    <span class="badge bg-success">Posted</span>
                                @else
                                    <span class="badge bg-danger">Void</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="text-muted small">Deskripsi</div>
                            <div class="fw-semibold">{{ $jd->deskripsi }}</div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted small">Tipe / Sumber</div>
                            <div>{{ ucfirst($jd->tipe) }} / {{ ucfirst($jd->sumber) }}</div>
                        </div>
                    </div>

                    {{-- Tabel detail baris --}}
                    <table class="table table-bordered table-sm align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width:5%">#</th>
                                <th>Akun</th>
                                <th class="text-end" style="width:22%">Debit</th>
                                <th class="text-end" style="width:22%">Kredit</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($jd->details as $baris)
                            <tr>
                                <td class="text-center text-muted small">{{ $loop->iteration }}</td>
                                <td>
                                    <span class="font-monospace text-muted small">{{ $baris->coa?->kode_akun }}</span>
                                    <span class="ms-1">{{ $baris->coa?->nama_akun }}</span>
                                </td>
                                <td class="text-end font-monospace">
                                    @if($baris->debit > 0)
                                        Rp {{ number_format($baris->debit, 0, ',', '.') }}
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-end font-monospace">
                                    @if($baris->kredit > 0)
                                        Rp {{ number_format($baris->kredit, 0, ',', '.') }}
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-muted small">{{ $baris->memo }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="2" class="text-end">TOTAL</td>
                                <td class="text-end font-monospace">
                                    Rp {{ number_format($jd->details->sum('debit'), 0, ',', '.') }}
                                </td>
                                <td class="text-end font-monospace">
                                    Rp {{ number_format($jd->details->sum('kredit'), 0, ',', '.') }}
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>

                    @if($jd->isReversal())
                        <div class="alert alert-info py-2 small mb-0">
                            <i class="bi bi-info-circle me-1"></i>
                            Jurnal ini adalah reversal dari jurnal
                            <strong>{{ $jd->jurnalAsli?->no_jurnal ?? '#'.$jd->reversal_of }}</strong>
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" wire:click="tutupModal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- ── Modal: Konfirmasi Void ───────────────────────────────────────────── --}}
    @if($showModalVoid && $this->jurnalVoid)
    @php $jv = $this->jurnalVoid; @endphp
    <div class="modal fade show d-block" tabindex="-1" style="background:rgba(0,0,0,.5)" role="dialog">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header border-danger">
                    <h5 class="modal-title fw-bold text-danger">
                        <i class="bi bi-x-circle-fill me-2"></i>Konfirmasi Void Jurnal
                    </h5>
                    <button type="button" class="btn-close" wire:click="tutupModal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning py-2 mb-3">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Void akan membuat <strong>jurnal balik (reversal)</strong> secara otomatis.
                        Jurnal asli tidak dihapus — hanya berubah status menjadi <strong>Void</strong>.
                    </div>

                    <div class="mb-3">
                        <div class="text-muted small">Jurnal yang akan di-void:</div>
                        <div class="fw-bold font-monospace">{{ $jv->no_jurnal }}</div>
                        <div class="small text-muted">
                            {{ $jv->tgl?->format('d/m/Y') }} |
                            {{ $jv->cabang?->kode }} |
                            {{ Str::limit($jv->deskripsi, 80) }}
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Alasan Void (opsional)</label>
                        <input type="text"
                            class="form-control"
                            wire:model.blur="voidAlasan"
                            placeholder="Contoh: Salah input COA, duplikat transaksi...">
                    </div>

                    @error('void')
                        <div class="alert alert-danger py-2">
                            <i class="bi bi-exclamation-circle me-1"></i>{{ $message }}
                        </div>
                    @enderror
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" wire:click="tutupModal">Batal</button>
                    <button type="button"
                        class="btn btn-danger"
                        wire:click="konfirmasiVoid"
                        wire:loading.attr="disabled"
                        wire:target="konfirmasiVoid">
                        <span wire:loading.remove wire:target="konfirmasiVoid">
                            <i class="bi bi-x-circle me-1"></i>Ya, Void Jurnal Ini
                        </span>
                        <span wire:loading wire:target="konfirmasiVoid">
                            <span class="spinner-border spinner-border-sm me-1"></span>Memproses...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
