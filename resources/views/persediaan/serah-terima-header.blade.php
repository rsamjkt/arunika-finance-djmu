<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <h4 class="mb-0 fw-bold">
            <i class="bi bi-box-arrow-in-down text-success me-2"></i>Serah-Terima Transfer Stok
        </h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('persediaan.stok') }}">Persediaan</a></li>
                <li class="breadcrumb-item active">Serah-Terima</li>
            </ol>
        </nav>
    </div>
    <a href="{{ route('persediaan.stok') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Stok
    </a>
</div>

@if($pesanSukses)
<div class="alert alert-success alert-dismissible fade show shadow-sm mb-3" role="alert">
    <i class="bi bi-check-circle-fill me-2"></i>{{ $pesanSukses }}
    <button type="button" class="btn-close" wire:click="$set('pesanSukses', null)"></button>
</div>
@endif

<div class="alert alert-info py-2 mb-3">
    <i class="bi bi-info-circle me-2"></i>
    <small>Stok berstatus <strong>IN-TRANSIT</strong> — sudah keluar dari cabang asal, belum dikonfirmasi di tujuan.
    Konfirmasi akan memperbarui saldo stok dan memposting jurnal.</small>
</div>
