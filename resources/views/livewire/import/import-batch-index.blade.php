
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-upload text-primary me-2"></i>Import Batch (Excel/CSV)
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Import</li>
                </ol>
            </nav>
        </div>
        @can('import.upload')
        <button class="btn btn-primary btn-sm" wire:click="$set('tab', 'upload')">
            <i class="bi bi-plus-circle me-1"></i>Upload File
        </button>
        @endcan
    </div>

    @if(session('ok'))
    <div class="alert alert-success alert-dismissible" role="alert">
        <i class="bi bi-check-circle me-2"></i>{{ session('ok') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    @if(session('warning'))
    <div class="alert alert-warning alert-dismissible" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i>{{ session('warning') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible" role="alert">
        <i class="bi bi-x-circle me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    {{-- Tab Upload --}}
    @if($tab === 'upload')
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between">
            <h6 class="mb-0 fw-bold"><i class="bi bi-file-earmark-arrow-up me-2"></i>Upload File Import</h6>
            <button wire:click="$set('tab', 'daftar')" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </button>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Cabang <span class="text-danger">*</span></label>
                    <select wire:model="cabangId" class="form-select @error('cabangId') is-invalid @enderror">
                        <option value="">-- Pilih Cabang --</option>
                        @foreach($cabangList as $c)
                        <option value="{{ $c->id }}">{{ $c->nama }}</option>
                        @endforeach
                    </select>
                    @error('cabangId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label">Jenis Data <span class="text-danger">*</span></label>
                    <select wire:model="jenis" class="form-select @error('jenis') is-invalid @enderror">
                        <option value="">-- Pilih Jenis --</option>
                        <option value="kasir_harian">Kasir Harian</option>
                        <option value="pemakaian_obat">Pemakaian Obat</option>
                        <option value="mutasi_persediaan">Mutasi Persediaan</option>
                        <option value="stok_awal">Stok Awal</option>
                        <option value="pembelian">Pembelian</option>
                        <option value="ringkasan_keuangan">Ringkasan Keuangan</option>
                    </select>
                    @error('jenis') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label">Periode <span class="text-danger">*</span></label>
                    <input type="month" wire:model="periode" class="form-control @error('periode') is-invalid @enderror">
                    @error('periode') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-12">
                    <label class="form-label">File Excel/CSV <span class="text-danger">*</span></label>
                    <input type="file" wire:model="file" accept=".xlsx,.xls,.csv"
                           class="form-control @error('file') is-invalid @enderror">
                    <div class="form-text">Format: .xlsx, .xls, .csv. Maks 10 MB.</div>
                    @error('file') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-12">
                    <button wire:click="upload" wire:loading.attr="disabled" class="btn btn-primary">
                        <span wire:loading.remove><i class="bi bi-upload me-1"></i>Upload & Simpan</span>
                        <span wire:loading><span class="spinner-border spinner-border-sm me-1"></span>Mengupload...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Daftar Batch --}}
    <div class="card shadow-sm">
        <div class="card-header">
            <h6 class="mb-0 fw-bold"><i class="bi bi-list me-2"></i>Riwayat Import Batch</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No Batch</th>
                            <th>Cabang</th>
                            <th>Jenis</th>
                            <th>Periode</th>
                            <th>File</th>
                            <th class="text-center">Baris</th>
                            <th>Status</th>
                            <th>Upload Oleh</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($batches as $batch)
                        <tr>
                            <td><code>{{ $batch->no_batch }}</code></td>
                            <td>{{ $batch->cabang->nama ?? '-' }}</td>
                            <td>{{ str_replace('_', ' ', ucfirst($batch->jenis)) }}</td>
                            <td>{{ $batch->periode }}</td>
                            <td class="small text-truncate" style="max-width:150px" title="{{ $batch->nama_file }}">
                                {{ $batch->nama_file }}
                            </td>
                            <td class="text-center">
                                <span class="text-success">{{ $batch->jml_valid }}</span>/{{ $batch->jml_baris }}
                                @if($batch->jml_gagal > 0)
                                    <span class="text-danger">({{ $batch->jml_gagal }} err)</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $statusClass = match($batch->status) {
                                        'draft'        => 'secondary',
                                        'tervalidasi'  => 'info',
                                        'terposting'   => 'success',
                                        'batal'        => 'danger',
                                        default        => 'light',
                                    };
                                @endphp
                                <span class="badge bg-{{ $statusClass }}">{{ ucfirst($batch->status) }}</span>
                            </td>
                            <td class="small">{{ optional($batch->user)->name ?? '-' }}</td>
                            <td class="small">{{ $batch->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-4 d-block mb-2"></i>Belum ada import batch.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($batches->hasPages())
        <div class="card-footer">{{ $batches->links() }}</div>
        @endif
    </div>
