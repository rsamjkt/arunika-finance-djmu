
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-cash-coin text-success me-2"></i>Pembayaran Hutang
            </h4>
        </div>
        <a href="{{ route('pembelian.hutang') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>

    @error('umum')
    <div class="alert alert-danger alert-dismissible" role="alert">
        <i class="bi bi-exclamation-circle me-2"></i>{{ $message }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @enderror

    <div class="row g-4 justify-content-center">
        <div class="col-lg-6">
            <div class="card shadow-sm mb-3">
                <div class="card-header py-2">
                    <h6 class="mb-0">Info Hutang</h6>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-5">Vendor</dt>
                        <dd class="col-7">{{ $this->hutang->vendor->nama }}</dd>
                        <dt class="col-5">No Invoice</dt>
                        <dd class="col-7">{{ $this->hutang->invoice->no_invoice }}</dd>
                        <dt class="col-5">Jatuh Tempo</dt>
                        <dd class="col-7">{{ \Carbon\Carbon::parse($this->hutang->jatuh_tempo)->format('d/m/Y') }}</dd>
                        <dt class="col-5">Jumlah Hutang</dt>
                        <dd class="col-7 fw-bold">Rp {{ number_format($this->hutang->jumlah, 0, ',', '.') }}</dd>
                        <dt class="col-5">Sisa Hutang</dt>
                        <dd class="col-7 fw-bold text-danger">Rp {{ number_format($this->hutang->sisa, 0, ',', '.') }}</dd>
                    </dl>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header py-2">
                    <h6 class="mb-0">Form Pembayaran</h6>
                </div>
                <div class="card-body">
                    <form wire:submit="simpan">
                        <div class="mb-3">
                            <label class="form-label">Rekening/Bank <span class="text-danger">*</span></label>
                            <select class="form-select @error('akun_bank_id') is-invalid @enderror"
                                    wire:model="akun_bank_id">
                                <option value="">-- Pilih Rekening --</option>
                                @foreach($this->akunBankList as $ab)
                                    <option value="{{ $ab->id }}">{{ $ab->nama }} — {{ $ab->no_rekening }}</option>
                                @endforeach
                            </select>
                            @error('akun_bank_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tanggal Bayar <span class="text-danger">*</span></label>
                            <input type="date" class="form-control @error('tgl') is-invalid @enderror"
                                   wire:model="tgl">
                            @error('tgl') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Jumlah Bayar <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" min="1" step="1"
                                       class="form-control text-end @error('jumlah') is-invalid @enderror"
                                       wire:model.live="jumlah">
                                @error('jumlah') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">PPh 23 Dipotong</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" min="0" step="1"
                                       class="form-control text-end"
                                       wire:model.live="pph23">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">No Referensi / No Bukti Transfer</label>
                            <input type="text" class="form-control" wire:model.blur="no_referensi"
                                   placeholder="mis. TRF-20260610-001">
                        </div>
                        <div class="alert alert-info py-2">
                            Net Bayar ke Vendor: <strong>Rp {{ number_format($this->netBayar, 0, ',', '.') }}</strong>
                        </div>
                        <button type="submit" class="btn btn-success w-100"
                                wire:loading.attr="disabled" wire:target="simpan"
                                @if($saving) disabled @endif>
                            <span wire:loading wire:target="simpan" class="spinner-border spinner-border-sm me-2"></span>
                            <i class="bi bi-check-circle me-2" wire:loading.remove wire:target="simpan"></i>
                            Simpan Pembayaran
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
