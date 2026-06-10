
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-credit-card text-danger me-2"></i>Hutang Usaha
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Hutang</li>
                </ol>
            </nav>
        </div>
        <div>
            <span class="badge bg-danger fs-6">
                Total Sisa: Rp {{ number_format($this->totalSisa, 0, ',', '.') }}
            </span>
        </div>
    </div>

    @if(session('ok'))
    <div class="alert alert-success alert-dismissible" role="alert">
        {{ session('ok') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">
            <livewire:pembelian.hutang-index />
        </div>
    </div>
