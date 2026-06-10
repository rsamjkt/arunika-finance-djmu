<div>

    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-receipt text-primary me-2"></i>Kasir Harian
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('kasir.index') }}">Kasir</a></li>
                    <li class="breadcrumb-item active">Transaksi Baru</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('kasir.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>

    {{-- Error --}}
    @error('umum')
    <div class="alert alert-danger alert-dismissible" role="alert">
        <i class="bi bi-exclamation-circle me-2"></i>{{ $message }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @enderror
    @error('stok')
    <div class="alert alert-warning" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i>{{ $message }}
    </div>
    @enderror

    <form wire:submit="simpan" autocomplete="off">
        <div class="row g-4">
            {{-- ── Kolom kiri: Header ──────────────────────────────────────── --}}
            <div class="col-lg-8">
                <div class="card shadow-sm mb-4">
                    <div class="card-header py-3">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-person-lines-fill me-2"></i>Data Pasien</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Cabang <span class="text-danger">*</span></label>
                                <select class="form-select @error('cabang_id') is-invalid @enderror"
                                        wire:model.live="cabang_id">
                                    <option value="">-- Pilih Cabang --</option>
                                    @foreach($this->cabangList as $c)
                                        <option value="{{ $c->id }}">{{ $c->nama }}</option>
                                    @endforeach
                                </select>
                                @error('cabang_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Tanggal <span class="text-danger">*</span></label>
                                <input type="date" class="form-control @error('tgl') is-invalid @enderror"
                                       wire:model="tgl">
                                @error('tgl') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Shift</label>
                                <select class="form-select" wire:model="shift">
                                    <option value="P">Pagi</option>
                                    <option value="S">Sore</option>
                                    <option value="M">Malam</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Jaminan <span class="text-danger">*</span></label>
                                <select class="form-select @error('jaminan') is-invalid @enderror"
                                        wire:model.live="jaminan">
                                    <option value="BPJS">BPJS Kesehatan</option>
                                    <option value="Swasta">Umum / Swasta</option>
                                    <option value="Asuransi">Asuransi</option>
                                </select>
                                @error('jaminan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">No RM Pasien (Khanza)</label>
                                <input type="text" class="form-control" placeholder="mis. 00001234"
                                       wire:model.blur="pasien_ref"
                                       wire:loading.attr="disabled" wire:target="updatedPasienRef">
                                <div class="form-text">Isi untuk auto-cek piutang lama</div>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label">Nama Pasien <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('nama_pasien') is-invalid @enderror"
                                       placeholder="Nama lengkap pasien"
                                       wire:model.blur="nama_pasien">
                                @error('nama_pasien') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Jadwal HD</label>
                                <input type="text" class="form-control" placeholder="mis. Senin/Rabu/Jumat"
                                       wire:model.blur="jadwal_hd">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">No Rawat (Khanza)</label>
                                <input type="text" class="form-control" wire:model.blur="no_rawat">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Keterangan</label>
                                <input type="text" class="form-control" wire:model.blur="keterangan">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── Grid Obat ─────────────────────────────────────────── --}}
                <div class="card shadow-sm">
                    <div class="card-header py-3 d-flex align-items-center justify-content-between">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-capsule me-2"></i>Obat / BMHP</h6>
                        <button type="button" class="btn btn-sm btn-outline-primary" wire:click="addRow">
                            <i class="bi bi-plus-circle me-1"></i>Tambah Baris
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width:35%">Barang</th>
                                        <th style="width:10%">Qty</th>
                                        <th style="width:15%">Harga</th>
                                        <th style="width:12%">Penjamin</th>
                                        <th style="width:15%">Jumlah</th>
                                        <th style="width:13%">Stok</th>
                                        <th style="width:5%"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($rows as $i => $row)
                                    <tr wire:key="row-{{ $i }}" class="{{ ! empty($row['stok_error']) ? 'table-danger' : '' }}">
                                        <td>
                                            <select class="form-select form-select-sm"
                                                    wire:model="rows.{{ $i }}.barang_id"
                                                    wire:change="updateBarang({{ $i }})">
                                                <option value="">-- Pilih Barang --</option>
                                                @foreach($this->barangList as $b)
                                                    <option value="{{ $b->id }}">{{ $b->nama }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0.01"
                                                   class="form-control form-control-sm text-end"
                                                   wire:model.blur="rows.{{ $i }}.qty"
                                                   wire:change="updateQtyHarga({{ $i }})">
                                        </td>
                                        <td>
                                            <input type="number" step="1" min="0"
                                                   class="form-control form-control-sm text-end"
                                                   wire:model.blur="rows.{{ $i }}.harga"
                                                   wire:change="updateQtyHarga({{ $i }})">
                                        </td>
                                        <td>
                                            <select class="form-select form-select-sm" wire:model="rows.{{ $i }}.penjamin">
                                                <option value="PT">PT</option>
                                                <option value="koperasi">Koperasi</option>
                                            </select>
                                        </td>
                                        <td class="text-end fw-semibold">
                                            Rp {{ number_format((float)($row['jumlah'] ?? 0), 0, ',', '.') }}
                                        </td>
                                        <td>
                                            @if(! empty($row['stok_error']))
                                                <span class="badge bg-danger" title="{{ $row['stok_error'] }}">
                                                    <i class="bi bi-exclamation-circle"></i>
                                                    {{ $row['stok_tersedia'] }}
                                                </span>
                                            @elseif(isset($row['stok_tersedia']) && $row['stok_tersedia'] !== 0)
                                                <span class="badge bg-success">{{ $row['stok_tersedia'] }}</span>
                                            @else
                                                <span class="text-muted small">-</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-link text-danger p-0"
                                                    wire:click="removeRow({{ $i }})"
                                                    title="Hapus baris">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-3">
                                            Belum ada obat. Klik "Tambah Baris" untuk menambahkan.
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <td colspan="4" class="text-end fw-bold">Total Obat:</td>
                                        <td class="text-end fw-bold">Rp {{ number_format($this->totalObat, 0, ',', '.') }}</td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ── Kolom kanan: Pembayaran ─────────────────────────────── --}}
            <div class="col-lg-4">
                <div class="card shadow-sm mb-3">
                    <div class="card-header py-3">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-cash-stack me-2"></i>Pembayaran</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Tarif Tindakan HD</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" min="0" step="1000"
                                       class="form-control text-end @error('tarif') is-invalid @enderror"
                                       wire:model.blur="tarif">
                                @error('tarif') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <hr>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Total Tagihan:</span>
                            <strong>Rp {{ number_format($this->totalTagihan, 0, ',', '.') }}</strong>
                        </div>
                        <hr>

                        <div class="mb-3">
                            <label class="form-label">Bayar Tunai (Cash)</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" min="0" step="1000"
                                       class="form-control text-end" wire:model.blur="cash">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Bayar Transfer</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" min="0" step="1000"
                                       class="form-control text-end" wire:model.blur="transfer">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">
                                Bayar Piutang Lama (AR Bayar)
                                @if((float)$ar_bayar > 0)
                                    <span class="badge bg-warning text-dark ms-1">
                                        Rp {{ number_format((float)$ar_bayar, 0, ',', '.') }}
                                    </span>
                                @endif
                            </label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" min="0" step="1000"
                                       class="form-control text-end" wire:model.blur="ar_bayar">
                            </div>
                            <div class="form-text">Pembayaran piutang bulan sebelumnya</div>
                        </div>
                    </div>
                </div>

                {{-- Ringkasan --}}
                <div class="card shadow-sm mb-3 {{ $this->sisaBayar > 0 ? 'border-warning' : 'border-success' }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Tarif HD:</span>
                            <span>Rp {{ number_format((float)$tarif, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Total Obat:</span>
                            <span>Rp {{ number_format($this->totalObat, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 fw-bold">
                            <span>Total Tagihan:</span>
                            <span>Rp {{ number_format($this->totalTagihan, 0, ',', '.') }}</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-2 text-success">
                            <span>Dibayar:</span>
                            <span>Rp {{ number_format((float)$cash + (float)$transfer + (float)$ar_bayar, 0, ',', '.') }}</span>
                        </div>
                        @if($this->sisaBayar > 0)
                        <div class="d-flex justify-content-between fw-bold text-warning">
                            <span>Piutang Bulan Ini:</span>
                            <span>Rp {{ number_format($this->sisaBayar, 0, ',', '.') }}</span>
                        </div>
                        @else
                        <div class="d-flex justify-content-between fw-bold text-success">
                            <span><i class="bi bi-check-circle me-1"></i>Lunas</span>
                            <span>—</span>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Tombol Simpan --}}
                <button type="submit"
                        class="btn btn-primary w-100 btn-lg"
                        wire:loading.attr="disabled"
                        wire:target="simpan"
                        @if($submitting) disabled @endif>
                    <span wire:loading wire:target="simpan" class="spinner-border spinner-border-sm me-2"></span>
                    <i class="bi bi-save me-2" wire:loading.remove wire:target="simpan"></i>
                    Simpan Transaksi
                </button>
            </div>
        </div>
    </form>
</div>
