<x-app-layout>
    <x-slot name="title">Bagan Akun (COA)</x-slot>

    {{-- Header halaman --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-list-ol text-primary me-2"></i>Bagan Akun (COA)
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Bagan Akun</li>
                </ol>
            </nav>
        </div>
    </div>

    {{-- Ringkasan per tipe akun --}}
    @php
        $tipeCounts = \App\Models\Coa::where('aktif', true)
            ->where('level', 3)
            ->groupBy('tipe')
            ->selectRaw('tipe, count(*) as total')
            ->pluck('total', 'tipe');
    @endphp
    <div class="row g-2 mb-4">
        @foreach(['Aset' => 'primary', 'Kewajiban' => 'danger', 'Modal' => 'success', 'Pendapatan' => 'info', 'HPP' => 'purple', 'Beban' => 'warning', 'NonOperasional' => 'secondary'] as $tipe => $warna)
        <div class="col-6 col-md-3 col-lg">
            <div class="card border-0 shadow-sm text-center py-2">
                <div class="card-body py-2 px-3">
                    <div class="fw-bold" style="{{ $warna === 'purple' ? 'color:#6f42c1' : '' }}">
                        {{ $tipeCounts[$tipe] ?? 0 }}
                    </div>
                    <div class="text-muted" style="font-size:.75rem">{{ $tipe }}</div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Tabel COA --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
            <h6 class="mb-0 fw-semibold">Daftar Akun</h6>
            @can('coa.manage')
            <button class="btn btn-sm btn-primary">
                <i class="bi bi-plus-lg me-1"></i>Tambah Akun
            </button>
            @endcan
        </div>
        <div class="card-body">
            <livewire:master.coa-index />
        </div>
    </div>
</x-app-layout>
