<x-app-layout>
    <x-slot name="title">Tarif Tindakan</x-slot>

    {{-- Header halaman --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-tag text-primary me-2"></i>Tarif Tindakan
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Tarif Tindakan</li>
                </ol>
            </nav>
        </div>

        @can('master.manage')
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTarif">
            <i class="bi bi-plus-lg me-1"></i>Tambah Tarif
        </button>
        @endcan
    </div>

    {{-- KPI Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center" style="width:46px;height:46px">
                        <i class="bi bi-tag text-primary fs-5"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Tarif</div>
                        <div class="fw-bold fs-5">{{ \App\Models\Tarif::count() }}</div>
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
                        <div class="fw-bold fs-5">{{ \App\Models\Tarif::where('aktif', true)->count() }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-success bg-opacity-10 d-flex align-items-center justify-content-center" style="width:46px;height:46px">
                        <i class="bi bi-shield-check text-success fs-5"></i>
                    </div>
                    <div>
                        <div class="text-muted small">BPJS</div>
                        <div class="fw-bold fs-5">{{ \App\Models\Tarif::where('jaminan', 'BPJS')->count() }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-warning bg-opacity-10 d-flex align-items-center justify-content-center" style="width:46px;height:46px">
                        <i class="bi bi-person-vcard text-warning fs-5"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Swasta</div>
                        <div class="fw-bold fs-5">{{ \App\Models\Tarif::where('jaminan', 'Swasta')->count() }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabel PowerGrid --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="mb-0 fw-semibold">Daftar Tarif Tindakan</h6>
        </div>
        <div class="card-body p-0">
            <livewire:master.tarif-index />
        </div>
    </div>
</x-app-layout>
