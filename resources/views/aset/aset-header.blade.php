<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <h4 class="mb-0 fw-bold">
            <i class="bi bi-building text-primary me-2"></i>Daftar Aset Tetap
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
