
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-arrow-left-right text-primary me-2"></i>Dashboard Rekonsiliasi Khanza
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Rekonsiliasi Khanza</li>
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

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible" role="alert">
        <i class="bi bi-x-circle me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    @if(env('KHANZA_MODE') === 'mock')
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle me-2"></i>
        <strong>Mode Mock aktif</strong> — Data Khanza adalah simulasi. Set <code>KHANZA_MODE=</code> dan konfigurasikan koneksi DB Khanza untuk data nyata.
    </div>
    @endif

    {{-- Filter Periode --}}
    <div class="card shadow-sm mb-4">
        <div class="card-body py-2">
            <div class="row g-2 align-items-center">
                <div class="col-auto">
                    <label class="col-form-label small fw-semibold">Periode:</label>
                </div>
                <div class="col-auto">
                    <input type="month" wire:model.live="periode" class="form-control form-control-sm">
                </div>
                <div class="col-auto">
                    <label class="col-form-label small fw-semibold">Cabang:</label>
                </div>
                <div class="col-auto">
                    <select wire:model.live="filterCabang" class="form-select form-select-sm">
                        <option value="">Semua Cabang</option>
                        @foreach($cabangKhanza as $c)
                        <option value="{{ $c->id }}">{{ $c->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    {{-- Kartu per Cabang Khanza --}}
    <div class="row g-4">
        @foreach($cabangKhanza as $cabang)
        <div class="col-md-6 col-xl-4">
            <div class="card shadow-sm h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0 fw-bold">{{ $cabang->nama }}</h6>
                        <small class="text-muted">{{ $cabang->khanza_connection ?? '-' }}</small>
                    </div>
                    @can('khanza.sync')
                    <button wire:click="syncCabang({{ $cabang->id }})"
                            wire:loading.attr="disabled"
                            wire:target="syncCabang({{ $cabang->id }})"
                            class="btn btn-sm btn-outline-primary">
                        <span wire:loading.remove wire:target="syncCabang({{ $cabang->id }})">
                            <i class="bi bi-arrow-repeat me-1"></i>Sync
                        </span>
                        <span wire:loading wire:target="syncCabang({{ $cabang->id }})">
                            <span class="spinner-border spinner-border-sm"></span>
                        </span>
                    </button>
                    @endcan
                </div>
                <div class="card-body">
                    @if(isset($rekonsData[$cabang->id]) && $rekonsData[$cabang->id]->isNotEmpty())
                        @php $logs = $rekonsData[$cabang->id]; @endphp
                        @foreach($logs->take(3) as $log)
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                            <div>
                                <span class="badge bg-light text-dark border">{{ ucfirst($log->jenis) }}</span>
                                <small class="ms-1 text-muted">{{ $log->periode }}</small>
                            </div>
                            <div class="text-end">
                                @if($log->status === 'cocok')
                                    <span class="badge bg-success">Cocok</span>
                                @elseif($log->status === 'selisih')
                                    <span class="badge bg-danger">Selisih</span>
                                    <div class="small text-danger">Rp {{ number_format(abs($log->selisih), 0, ',', '.') }}</div>
                                @else
                                    <span class="badge bg-warning text-dark">Tidak Ada</span>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    @else
                        <p class="text-muted small mb-0">Belum ada data rekonsiliasi untuk periode {{ $periode }}.</p>
                    @endif
                </div>
            </div>
        </div>
        @endforeach

        @if($cabangKhanza->isEmpty())
        <div class="col-12">
            <div class="alert alert-info">
                <i class="bi bi-info-circle me-2"></i>
                Belum ada cabang dengan tipe koneksi Khanza. Konfigurasikan di Master Data Cabang.
            </div>
        </div>
        @endif
    </div>
