<x-app-layout>
    <x-slot name="title">Master Cabang</x-slot>

    {{-- Header halaman --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-hospital text-primary me-2"></i>Master Cabang
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Master Cabang</li>
                </ol>
            </nav>
        </div>
    </div>

    {{-- Kartu informasi singkat --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center" style="width:46px;height:46px">
                        <i class="bi bi-hospital text-primary fs-5"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Cabang</div>
                        <div class="fw-bold fs-5">{{ \App\Models\Cabang::count() }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-success bg-opacity-10 d-flex align-items-center justify-content-center" style="width:46px;height:46px">
                        <i class="bi bi-check-circle text-success fs-5"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Aktif</div>
                        <div class="fw-bold fs-5">{{ \App\Models\Cabang::where('aktif', true)->count() }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-info bg-opacity-10 d-flex align-items-center justify-content-center" style="width:46px;height:46px">
                        <i class="bi bi-hdd-network text-info fs-5"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Pakai Khanza</div>
                        <div class="fw-bold fs-5">{{ \App\Models\Cabang::where('sumber_data', 'khanza')->count() }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-warning bg-opacity-10 d-flex align-items-center justify-content-center" style="width:46px;height:46px">
                        <i class="bi bi-upload text-warning fs-5"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Import</div>
                        <div class="fw-bold fs-5">{{ \App\Models\Cabang::where('sumber_data', 'import')->count() }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabel PowerGrid --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
            <h6 class="mb-0 fw-semibold">Daftar Cabang</h6>
            @can('master.manage')
            <button class="btn btn-sm btn-primary">
                <i class="bi bi-plus-lg me-1"></i>Tambah Cabang
            </button>
            @endcan
        </div>
        <div class="card-body">
            <livewire:master.cabang-index />
        </div>
    </div>
</x-app-layout>
