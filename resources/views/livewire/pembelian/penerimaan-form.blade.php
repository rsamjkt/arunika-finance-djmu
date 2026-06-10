
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-box-arrow-in-down text-primary me-2"></i>Penerimaan Barang
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('pembelian.po') }}">PO</a></li>
                    <li class="breadcrumb-item active">Penerimaan</li>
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

    <div class="card shadow-sm mb-3">
        <div class="card-header py-2">
            <h6 class="mb-0 fw-semibold">PO: {{ $this->po->no_po }} — {{ $this->po->vendor->nama }}</h6>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Tanggal Terima</label>
                    <input type="date" class="form-control" wire:model="tgl">
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header py-2">
            <h6 class="mb-0 fw-semibold"><i class="bi bi-list-check me-2"></i>Konfirmasi Qty Diterima</h6>
        </div>
        <div class="card-body p-0">
            <form wire:submit="simpan">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Barang</th>
                                <th class="text-end">Qty PO</th>
                                <th class="text-end">Sudah Diterima</th>
                                <th class="text-end">Sisa</th>
                                <th style="width:150px">Qty Terima Kali Ini</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($items as $i => $row)
                            <tr wire:key="gr-{{ $i }}">
                                <td>{{ $row['barang_nama'] }} <small class="text-muted">({{ $row['satuan'] }})</small></td>
                                <td class="text-end">{{ number_format($row['qty_po'], 2) }}</td>
                                <td class="text-end">{{ number_format($row['qty_terima_sebelumnya'], 2) }}</td>
                                <td class="text-end fw-semibold">{{ number_format($row['qty_sisa'], 2) }}</td>
                                <td>
                                    <input type="number" step="0.01" min="0"
                                           max="{{ $row['qty_sisa'] }}"
                                           class="form-control form-control-sm text-end"
                                           wire:model.blur="items.{{ $i }}.qty_terima">
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">Semua item PO sudah diterima penuh.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-3 border-top">
                    <button type="submit" class="btn btn-success"
                            wire:loading.attr="disabled" wire:target="simpan"
                            @if($saving) disabled @endif>
                        <span wire:loading wire:target="simpan" class="spinner-border spinner-border-sm me-2"></span>
                        <i class="bi bi-check-circle me-2" wire:loading.remove wire:target="simpan"></i>
                        Posting Penerimaan
                    </button>
                </div>
            </form>
        </div>
    </div>
