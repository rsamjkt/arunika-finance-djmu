<div>

    {{-- ── Header Halaman ─────────────────────────────────────────────────── --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-arrow-left-right text-primary me-2"></i>Transfer Stok Antar-Cabang
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('persediaan.stok') }}">Persediaan</a></li>
                    <li class="breadcrumb-item active">Transfer Stok</li>
                </ol>
            </nav>
        </div>

        <a href="{{ route('persediaan.stok') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>

    <div class="row g-4">
        {{-- ── Form Transfer ────────────────────────────────────────────────── --}}
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom">
                    <h6 class="mb-0 fw-semibold">
                        <i class="bi bi-send me-2 text-primary"></i>Form Transfer Stok
                    </h6>
                </div>
                <div class="card-body">

                    {{-- Pesan Sukses --}}
                    @if($pesanSukses)
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>{{ $pesanSukses }}
                        <button type="button" class="btn-close" wire:click="$set('pesanSukses', null)"></button>
                    </div>
                    @endif

                    {{-- Pesan Error --}}
                    @if($pesanError)
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $pesanError }}
                        <button type="button" class="btn-close" wire:click="$set('pesanError', null)"></button>
                    </div>
                    @endif

                    <form wire:submit="submit">

                        {{-- Pilih Barang --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Barang <span class="text-danger">*</span>
                            </label>
                            <select wire:model.live="barang_id"
                                    class="form-select @error('barang_id') is-invalid @enderror">
                                <option value="">— Pilih Barang —</option>
                                @foreach($this->listBarang as $barang)
                                <option value="{{ $barang->id }}">
                                    [{{ $barang->kode }}] {{ $barang->nama }} ({{ $barang->satuan }})
                                </option>
                                @endforeach
                            </select>
                            @error('barang_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Cabang Asal --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Cabang Asal <span class="text-danger">*</span>
                            </label>
                            <select wire:model.live="cabang_asal_id"
                                    class="form-select @error('cabang_asal_id') is-invalid @enderror">
                                <option value="">— Pilih Cabang Asal —</option>
                                @foreach($this->listCabang as $cabang)
                                <option value="{{ $cabang->id }}">{{ $cabang->nama }}</option>
                                @endforeach
                            </select>
                            @error('cabang_asal_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            {{-- Info saldo tersedia --}}
                            @if($saldoTersedia !== null)
                            <div class="form-text">
                                Stok tersedia di cabang asal:
                                <strong class="{{ $saldoTersedia <= 0 ? 'text-danger' : 'text-success' }}">
                                    {{ number_format($saldoTersedia, 2) }}
                                </strong>
                            </div>
                            @endif
                        </div>

                        {{-- Cabang Tujuan --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Cabang Tujuan <span class="text-danger">*</span>
                            </label>
                            <select wire:model="cabang_tujuan_id"
                                    class="form-select @error('cabang_tujuan_id') is-invalid @enderror">
                                <option value="">— Pilih Cabang Tujuan —</option>
                                @foreach($this->listCabang as $cabang)
                                <option value="{{ $cabang->id }}"
                                    {{ (string)$cabang->id === (string)$cabang_asal_id ? 'disabled' : '' }}>
                                    {{ $cabang->nama }}
                                </option>
                                @endforeach
                            </select>
                            @error('cabang_tujuan_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Kuantitas --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Kuantitas <span class="text-danger">*</span>
                            </label>
                            <input type="number"
                                   wire:model="qty"
                                   step="0.01"
                                   min="0.01"
                                   class="form-control @error('qty') is-invalid @enderror"
                                   placeholder="0.00">
                            @error('qty')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            @if($saldoTersedia !== null)
                            <div class="form-text">
                                Maks: {{ number_format($saldoTersedia, 2) }}
                            </div>
                            @endif
                        </div>

                        {{-- Keterangan --}}
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Keterangan</label>
                            <textarea wire:model="keterangan"
                                      class="form-control @error('keterangan') is-invalid @enderror"
                                      rows="2"
                                      placeholder="Tujuan transfer, instruksi pengiriman, dll."></textarea>
                            @error('keterangan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Info penting --}}
                        <div class="alert alert-info alert-sm mb-3 py-2">
                            <i class="bi bi-info-circle me-1"></i>
                            <small>Transfer akan berstatus <strong>IN-TRANSIT</strong> hingga dikonfirmasi
                            penerimaan oleh cabang tujuan.</small>
                        </div>

                        {{-- Tombol --}}
                        <div class="d-flex gap-2">
                            <button type="submit"
                                    class="btn btn-primary"
                                    wire:loading.attr="disabled"
                                    wire:target="submit">
                                <span wire:loading wire:target="submit"
                                      class="spinner-border spinner-border-sm me-1"></span>
                                <i wire:loading.remove wire:target="submit"
                                   class="bi bi-send-fill me-1"></i>
                                Kirim Transfer
                            </button>

                            <button type="button"
                                    class="btn btn-outline-secondary"
                                    wire:click="resetForm">
                                <i class="bi bi-x-circle me-1"></i>Reset
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>

        {{-- ── Panel Transfer In-Transit Terbaru ─────────────────────────── --}}
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-semibold">
                        <i class="bi bi-clock-history me-2 text-warning"></i>Sedang In-Transit
                    </h6>
                    <span class="badge bg-warning text-dark">{{ $this->daftarInTransit->count() }}</span>
                </div>
                <div class="card-body p-0">
                    @if($this->daftarInTransit->isEmpty())
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-inbox fs-4 d-block mb-2"></i>
                        Tidak ada transfer yang sedang in-transit.
                    </div>
                    @else
                    <div class="list-group list-group-flush">
                        @foreach($this->daftarInTransit as $m)
                        <div class="list-group-item px-3 py-2">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-semibold small">{{ $m->no_mutasi }}</div>
                                    <div class="text-muted small">{{ $m->barang?->nama }}</div>
                                    <div class="text-muted small">
                                        {{ $m->cabangAsal?->nama }} → {{ $m->cabangTujuan?->nama }}
                                    </div>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-warning text-dark">{{ number_format($m->qty, 2) }}</span>
                                    <div class="text-muted small mt-1">
                                        {{ $m->tgl_kirim?->format('d/m/Y') }}
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>
                @if($this->daftarInTransit->isNotEmpty())
                <div class="card-footer bg-white border-top">
                    <a href="{{ route('persediaan.serah_terima') }}" class="btn btn-success btn-sm w-100">
                        <i class="bi bi-box-arrow-in-down me-1"></i>Proses Serah-Terima
                    </a>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
