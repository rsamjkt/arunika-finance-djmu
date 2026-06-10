
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-building text-primary me-2"></i>Aset Tetap
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Aset Tetap</li>
                </ol>
            </nav>
        </div>
        @can('aset.penyusutan')
        <a href="{{ route('aset.penyusutan') }}" class="btn btn-warning btn-sm">
            <i class="bi bi-calculator me-1"></i>Jalankan Penyusutan
        </a>
        @endcan
    </div>

    @if(session('ok'))
    <div class="alert alert-success alert-dismissible" role="alert">
        <i class="bi bi-check-circle me-2"></i>{{ session('ok') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">
            <livewire:aset.aset-index />
        </div>
    </div>
