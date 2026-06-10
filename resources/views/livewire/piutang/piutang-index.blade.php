
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-person-check text-warning me-2"></i>Piutang Pasien
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Piutang Pasien</li>
                </ol>
            </nav>
        </div>
        <div>
            <span class="badge bg-warning text-dark fs-6">
                Total Sisa: Rp {{ number_format($this->totalSisaPiutang, 0, ',', '.') }}
            </span>
        </div>
    </div>

    {{-- Filter Periode --}}
    <div class="card shadow-sm mb-3">
        <div class="card-body py-2">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Periode</label>
                    <input type="month" class="form-control form-control-sm" wire:model.live="filterPeriode">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Status</label>
                    <select class="form-select form-select-sm" wire:model.live="filterStatus">
                        <option value="">Semua</option>
                        <option value="belum">Belum Lunas</option>
                        <option value="sebagian">Sebagian</option>
                        <option value="lunas">Lunas</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <livewire:piutang.piutang-index />
        </div>
    </div>

    {{-- Modal Bayar Piutang --}}
    @if($modalBayar)
    <div class="modal show d-block" tabindex="-1" style="background:rgba(0,0,0,0.5)">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Bayar Piutang Pasien</h5>
                    <button type="button" class="btn-close" wire:click="$set('modalBayar', false)"></button>
                </div>
                <div class="modal-body">
                    @error('bayar')
                    <div class="alert alert-danger py-2">{{ $message }}</div>
                    @enderror
                    <div class="mb-3">
                        <label class="form-label">Rekening/Bank</label>
                        <select class="form-select" wire:model="akunBankBayarId">
                            <option value="">-- Pilih --</option>
                            @foreach($this->akunBankList as $ab)
                                <option value="{{ $ab->id }}">{{ $ab->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jumlah Bayar</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" min="1" step="1" class="form-control text-end"
                                   wire:model.blur="jumlahBayar">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" wire:click="$set('modalBayar', false)">Batal</button>
                    <button class="btn btn-success" wire:click="simpanBayarPiutang"
                            wire:loading.attr="disabled" wire:target="simpanBayarPiutang"
                            @if($savingBayar) disabled @endif>
                        <span wire:loading wire:target="simpanBayarPiutang" class="spinner-border spinner-border-sm me-1"></span>
                        Simpan Pembayaran
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif
