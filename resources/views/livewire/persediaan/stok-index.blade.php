<div>

    {{-- ── Header Halaman ─────────────────────────────────────────────────── --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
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
            {{-- Toggle Filter Stok di Bawah Minimum --}}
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
                <i class="bi bi-box-arrow-in-down me-1"></i>Serah-Terima
            </a>
            @endcan
        </div>
    </div>

    {{-- ── Info Alert: Filter Stok Minim Aktif ─────────────────────────────── --}}
    @if($filterMinStok)
    <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-3" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <strong>Filter aktif:</strong> Menampilkan hanya barang dengan stok di bawah atau sama dengan minimum.
        <button type="button" class="btn-close" wire:click="toggleFilterMinStok"></button>
    </div>
    @endif

    {{-- ── Tabel PowerGrid ─────────────────────────────────────────────────── --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            @include('livewire-powergrid::components.table')
        </div>
    </div>

    {{-- ── Legenda Status ─────────────────────────────────────────────────────── --}}
    <div class="mt-3 d-flex gap-3 align-items-center small text-muted">
        <span><span class="badge bg-danger">Perlu Reorder</span> = Stok ≤ minimum stok</span>
        <span><span class="badge bg-success">Normal</span> = Stok masih aman</span>
    </div>
</div>
