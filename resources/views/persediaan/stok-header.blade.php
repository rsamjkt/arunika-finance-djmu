<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <h4 class="mb-0 fw-bold">
            <i class="bi bi-boxes text-primary me-2"></i>Saldo Stok Persediaan
        </h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item active">Persediaan</li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <button type="button"
                class="btn btn-sm {{ $filterMinStok ? 'btn-danger' : 'btn-outline-danger' }}"
                wire:click="toggleFilterMinStok"
                title="Tampilkan hanya stok di bawah minimum">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            Stok Minim {{ $filterMinStok ? '(Aktif)' : '' }}
        </button>
        @can('persediaan.transfer')
        <a href="{{ route('persediaan.transfer') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-arrow-left-right me-1"></i>Transfer Stok
        </a>
        @endcan
        @can('persediaan.serah_terima')
        <a href="{{ route('persediaan.serah_terima') }}" class="btn btn-success btn-sm">
            <i class="bi bi-clipboard-check me-1"></i>Serah Terima
        </a>
        @endcan
    </div>
</div>
