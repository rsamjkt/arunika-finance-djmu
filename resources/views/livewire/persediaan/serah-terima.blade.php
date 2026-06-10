<div>

    {{-- ── Header Halaman ─────────────────────────────────────────────────── --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-box-arrow-in-down text-success me-2"></i>Serah-Terima Transfer Stok
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('persediaan.stok') }}">Persediaan</a></li>
                    <li class="breadcrumb-item active">Serah-Terima</li>
                </ol>
            </nav>
        </div>

        <a href="{{ route('persediaan.stok') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Stok
        </a>
    </div>

    {{-- ── Pesan Sukses ────────────────────────────────────────────────────── --}}
    @if($pesanSukses)
    <div class="alert alert-success alert-dismissible fade show shadow-sm mb-3" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>{{ $pesanSukses }}
        <button type="button" class="btn-close" wire:click="$set('pesanSukses', null)"></button>
    </div>
    @endif

    {{-- ── Info: Apa itu Serah-Terima ────────────────────────────────────────── --}}
    <div class="alert alert-info py-2 mb-3">
        <i class="bi bi-info-circle me-2"></i>
        <small>Daftar di bawah adalah stok yang sedang <strong>IN-TRANSIT</strong> — sudah keluar dari
        gudang/cabang asal, tetapi belum dikonfirmasi penerimaan di cabang tujuan.
        Konfirmasi penerimaan akan memperbarui saldo stok dan memposting jurnal akuntansi.</small>
    </div>

    {{-- ── Tabel PowerGrid ─────────────────────────────────────────────────── --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            @include('livewire-powergrid::components.table')
        </div>
    </div>

    {{-- ── Modal Konfirmasi Penerimaan ────────────────────────────────────── --}}
    @if($showModal)
    @php
        $mutasi = \App\Models\StokMutasi::with(['barang','cabangAsal','cabangTujuan'])->find($mutasiId);
    @endphp
    <div class="modal fade show d-block" tabindex="-1" style="background:rgba(0,0,0,.5)" role="dialog">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-box-arrow-in-down me-2 text-success"></i>
                        Konfirmasi Penerimaan
                    </h5>
                    <button type="button" class="btn-close" wire:click="tutupModal"></button>
                </div>

                <div class="modal-body">
                    @if($pesanError)
                    <div class="alert alert-danger py-2">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $pesanError }}
                    </div>
                    @endif

                    @if($mutasi)
                    {{-- Info mutasi --}}
                    <div class="bg-light rounded p-3 mb-3 small">
                        <div class="row g-2">
                            <div class="col-6">
                                <div class="text-muted">No. Mutasi</div>
                                <div class="fw-semibold">{{ $mutasi->no_mutasi }}</div>
                            </div>
                            <div class="col-6">
                                <div class="text-muted">Barang</div>
                                <div class="fw-semibold">{{ $mutasi->barang?->nama }}</div>
                            </div>
                            <div class="col-6">
                                <div class="text-muted">Dari Cabang</div>
                                <div>{{ $mutasi->cabangAsal?->nama }}</div>
                            </div>
                            <div class="col-6">
                                <div class="text-muted">Ke Cabang</div>
                                <div>{{ $mutasi->cabangTujuan?->nama }}</div>
                            </div>
                            <div class="col-6">
                                <div class="text-muted">Qty Dikirim</div>
                                <div class="fw-semibold text-primary">
                                    {{ number_format($mutasi->qty, 2) }} {{ $mutasi->barang?->satuan }}
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="text-muted">Tgl Kirim</div>
                                <div>{{ $mutasi->tgl_kirim?->format('d/m/Y') }}</div>
                            </div>
                        </div>
                    </div>

                    {{-- Form konfirmasi --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Qty Diterima <span class="text-danger">*</span>
                        </label>
                        <input type="number"
                               wire:model="qtyDiterima"
                               step="0.01"
                               min="0.01"
                               max="{{ $mutasi->qty }}"
                               class="form-control @error('qtyDiterima') is-invalid @enderror">
                        @error('qtyDiterima')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">
                            Maks: {{ number_format($mutasi->qty, 2) }} {{ $mutasi->barang?->satuan }}.
                            Bila qty diterima &lt; qty kirim, selisih akan diposting sebagai beban (J-26).
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Tanggal Terima <span class="text-danger">*</span>
                        </label>
                        <input type="date"
                               wire:model="tglTerima"
                               class="form-control @error('tglTerima') is-invalid @enderror">
                        @error('tglTerima')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Keterangan Penerimaan</label>
                        <textarea wire:model="keteranganTerima"
                                  class="form-control"
                                  rows="2"
                                  placeholder="Kondisi barang, catatan penerimaan, dll."></textarea>
                    </div>
                    @endif
                </div>

                <div class="modal-footer">
                    <button type="button"
                            class="btn btn-secondary"
                            wire:click="tutupModal">
                        Batal
                    </button>
                    <button type="button"
                            class="btn btn-success"
                            wire:click="konfirmasiTerima"
                            wire:loading.attr="disabled"
                            wire:target="konfirmasiTerima">
                        <span wire:loading wire:target="konfirmasiTerima"
                              class="spinner-border spinner-border-sm me-1"></span>
                        <i wire:loading.remove wire:target="konfirmasiTerima"
                           class="bi bi-check2-circle me-1"></i>
                        Konfirmasi Diterima
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
