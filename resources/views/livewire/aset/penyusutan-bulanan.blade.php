
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-calculator text-warning me-2"></i>Penyusutan Bulanan Aset Tetap
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('aset.index') }}">Aset Tetap</a></li>
                    <li class="breadcrumb-item active">Penyusutan Bulanan</li>
                </ol>
            </nav>
        </div>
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

    <div class="row g-4">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-warning bg-opacity-10">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-play-circle me-2"></i>Trigger Penyusutan</h6>
                </div>
                <div class="card-body">
                    <div class="alert alert-info small">
                        <i class="bi bi-info-circle me-1"></i>
                        Proses ini <strong>idempoten</strong>: aset yang sudah tersusut untuk periode yang sama akan otomatis dilewati.
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Bulan <span class="text-danger">*</span></label>
                        <select wire:model="bulan" class="form-select @error('bulan') is-invalid @enderror">
                            @foreach(range(1, 12) as $b)
                            <option value="{{ $b }}">{{ \Carbon\Carbon::create(null, $b)->translatedFormat('F') }} ({{ $b }})</option>
                            @endforeach
                        </select>
                        @error('bulan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tahun <span class="text-danger">*</span></label>
                        <input type="number" wire:model="tahun" class="form-control @error('tahun') is-invalid @enderror"
                               min="2020" max="2099" placeholder="2026">
                        @error('tahun') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <button wire:click="jalankan"
                            wire:loading.attr="disabled"
                            class="btn btn-warning w-100"
                            onclick="return confirm('Yakin menjalankan penyusutan {{ $bulan }}/{{ $tahun }}?')">
                        <span wire:loading.remove>
                            <i class="bi bi-play-fill me-1"></i>Jalankan Penyusutan
                        </span>
                        <span wire:loading>
                            <span class="spinner-border spinner-border-sm me-1"></span>Memproses...
                        </span>
                    </button>
                </div>
            </div>
        </div>

        @if($hasilPenyusutan !== null)
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-list-check me-2"></i>Hasil Penyusutan {{ $bulan }}/{{ $tahun }}</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center mb-4">
                        <div class="col">
                            <div class="border rounded p-3 bg-success bg-opacity-10">
                                <div class="fs-3 fw-bold text-success">{{ $hasilPenyusutan['diproses'] }}</div>
                                <small class="text-muted">Diproses</small>
                            </div>
                        </div>
                        <div class="col">
                            <div class="border rounded p-3 bg-secondary bg-opacity-10">
                                <div class="fs-3 fw-bold text-secondary">{{ $hasilPenyusutan['diskip'] }}</div>
                                <small class="text-muted">Diskip</small>
                            </div>
                        </div>
                        <div class="col">
                            <div class="border rounded p-3 bg-danger bg-opacity-10">
                                <div class="fs-3 fw-bold text-danger">{{ $hasilPenyusutan['gagal'] }}</div>
                                <small class="text-muted">Gagal</small>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Kode Aset</th>
                                    <th>Status</th>
                                    <th class="text-end">Nilai Penyusutan</th>
                                    <th class="text-end">Nilai Buku</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($hasilPenyusutan['detail'] as $d)
                                <tr>
                                    <td><code>{{ $d['aset_kode'] }}</code></td>
                                    <td>
                                        @if($d['status'] === 'sukses')
                                            <span class="badge bg-success">Sukses</span>
                                        @elseif($d['status'] === 'skip')
                                            <span class="badge bg-secondary">Skip</span>
                                        @else
                                            <span class="badge bg-danger">Gagal</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        {{ isset($d['nilai_penyusutan']) ? 'Rp ' . number_format($d['nilai_penyusutan'], 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="text-end">
                                        {{ isset($d['nilai_buku']) ? 'Rp ' . number_format($d['nilai_buku'], 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="small text-muted">{{ $d['pesan'] ?? '' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
