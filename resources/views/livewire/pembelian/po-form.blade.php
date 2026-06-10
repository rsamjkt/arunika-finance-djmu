
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-cart-plus text-primary me-2"></i>{{ $poId ? 'Edit' : 'Buat' }} Purchase Order
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('pembelian.po') }}">PO</a></li>
                    <li class="breadcrumb-item active">{{ $poId ? 'Edit' : 'Buat Baru' }}</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('pembelian.po') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>

    @error('umum')
    <div class="alert alert-danger alert-dismissible" role="alert">
        <i class="bi bi-exclamation-circle me-2"></i>{{ $message }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @enderror

    <form wire:submit="simpan" autocomplete="off">
        <div class="row g-4">
            <div class="col-lg-8">
                {{-- Header PO --}}
                <div class="card shadow-sm mb-4">
                    <div class="card-header py-3">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-info-circle me-2"></i>Informasi PO</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Vendor <span class="text-danger">*</span></label>
                                <select class="form-select @error('vendor_id') is-invalid @enderror"
                                        wire:model="vendor_id">
                                    <option value="">-- Pilih Vendor --</option>
                                    @foreach($this->vendorList as $v)
                                        <option value="{{ $v->id }}">{{ $v->nama }} {{ $v->is_pkp ? '(PKP)' : '' }}</option>
                                    @endforeach
                                </select>
                                @error('vendor_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Cabang Tujuan <span class="text-danger">*</span></label>
                                <select class="form-select @error('cabang_id') is-invalid @enderror"
                                        wire:model="cabang_id">
                                    <option value="">-- Pilih Cabang --</option>
                                    @foreach($this->cabangList as $c)
                                        <option value="{{ $c->id }}">{{ $c->nama }}</option>
                                    @endforeach
                                </select>
                                @error('cabang_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tanggal PO <span class="text-danger">*</span></label>
                                <input type="date" class="form-control @error('tgl') is-invalid @enderror"
                                       wire:model="tgl">
                                @error('tgl') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tanggal Dibutuhkan</label>
                                <input type="date" class="form-control" wire:model="tgl_dibutuhkan">
                            </div>
                            <div class="col-md-4">
                                {{-- spacer --}}
                            </div>
                            <div class="col-12">
                                <label class="form-label">Catatan</label>
                                <textarea class="form-control" rows="2" wire:model.blur="catatan"
                                          placeholder="Catatan pembelian..."></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Grid Item PO --}}
                <div class="card shadow-sm">
                    <div class="card-header py-3 d-flex align-items-center justify-content-between">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-list-ul me-2"></i>Item PO</h6>
                        <button type="button" class="btn btn-sm btn-outline-primary" wire:click="tambahBaris">
                            <i class="bi bi-plus-circle me-1"></i>Tambah Item
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width:35%">Barang</th>
                                        <th style="width:10%">Qty</th>
                                        <th style="width:8%">Satuan</th>
                                        <th style="width:15%">Harga</th>
                                        <th style="width:10%">Diskon %</th>
                                        <th style="width:15%">Subtotal</th>
                                        <th style="width:7%"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($items as $i => $row)
                                    <tr wire:key="item-{{ $i }}">
                                        <td>
                                            <select class="form-select form-select-sm"
                                                    wire:model="items.{{ $i }}.barang_id"
                                                    wire:change="updateBarangInfo({{ $i }})">
                                                <option value="">-- Pilih --</option>
                                                @foreach($this->barangList as $b)
                                                    <option value="{{ $b->id }}">{{ $b->nama }}</option>
                                                @endforeach
                                            </select>
                                            @error("items.{$i}.barang_id")
                                            <small class="text-danger">{{ $message }}</small>
                                            @enderror
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0.01"
                                                   class="form-control form-control-sm text-end"
                                                   wire:model.blur="items.{{ $i }}.qty">
                                            @error("items.{$i}.qty")
                                            <small class="text-danger">{{ $message }}</small>
                                            @enderror
                                        </td>
                                        <td>
                                            <input type="text" class="form-control form-control-sm"
                                                   wire:model.blur="items.{{ $i }}.satuan">
                                        </td>
                                        <td>
                                            <input type="number" step="1" min="0"
                                                   class="form-control form-control-sm text-end"
                                                   wire:model.blur="items.{{ $i }}.harga">
                                            @error("items.{$i}.harga")
                                            <small class="text-danger">{{ $message }}</small>
                                            @enderror
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0" max="100"
                                                   class="form-control form-control-sm text-end"
                                                   wire:model.blur="items.{{ $i }}.diskon">
                                        </td>
                                        <td class="text-end fw-semibold small">
                                            @php
                                                $qty    = (float)($row['qty'] ?? 0);
                                                $harga  = (float)($row['harga'] ?? 0);
                                                $diskon = (float)($row['diskon'] ?? 0);
                                                $sub    = $qty * $harga * (1 - $diskon/100);
                                            @endphp
                                            Rp {{ number_format($sub, 0, ',', '.') }}
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-link btn-sm text-danger p-0"
                                                    wire:click="hapusBaris({{ $i }})">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-3">
                                            Belum ada item. Klik "Tambah Item".
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kolom kanan: Ringkasan --}}
            <div class="col-lg-4">
                <div class="card shadow-sm mb-3">
                    <div class="card-header py-3">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-calculator me-2"></i>Ringkasan</h6>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Total DPP:</span>
                            <strong>Rp {{ number_format($this->totalDpp, 0, ',', '.') }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2 text-muted small">
                            <span>PPN (dihitung saat GR):</span>
                            <span>—</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold">
                            <span>Estimasi Total:</span>
                            <span class="text-primary">Rp {{ number_format($this->totalDpp, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <button type="submit"
                        class="btn btn-primary w-100"
                        wire:loading.attr="disabled"
                        wire:target="simpan"
                        @if($saving) disabled @endif>
                    <span wire:loading wire:target="simpan" class="spinner-border spinner-border-sm me-2"></span>
                    <i class="bi bi-save me-2" wire:loading.remove wire:target="simpan"></i>
                    Simpan PO
                </button>
            </div>
        </div>
    </form>
