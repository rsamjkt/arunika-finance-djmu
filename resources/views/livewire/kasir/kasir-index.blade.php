
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-receipt text-primary me-2"></i>Transaksi Kasir Harian
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Kasir</li>
                </ol>
            </nav>
        </div>
        @can('kasir.create')
        <a href="{{ route('kasir.buat') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle me-1"></i>Transaksi Baru
        </a>
        @endcan
    </div>

    @if(session('ok'))
    <div class="alert alert-success alert-dismissible" role="alert">
        <i class="bi bi-check-circle me-2"></i>{{ session('ok') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">
            <livewire:kasir.kasir-index />
        </div>
    </div>
