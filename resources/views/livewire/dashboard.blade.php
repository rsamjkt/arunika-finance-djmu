{{--
    Dashboard Utama DJMU Finance
    Menampilkan KPI, jurnal terbaru, kasir terbaru, dan alert stok minimum.
--}}
<div>
    {{-- ── Judul halaman ──────────────────────────────────────────────── --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-speedometer2 text-primary me-2"></i>Dashboard
            </h4>
            <div class="text-muted small">
                {{ \Carbon\Carbon::now()->locale('id')->isoFormat('dddd, D MMMM YYYY') }}
            </div>
        </div>
        <button wire:click="$refresh" class="btn btn-sm btn-outline-secondary" title="Perbarui data">
            <i class="bi bi-arrow-clockwise"></i>
        </button>
    </div>

    {{-- ── KPI Cards ───────────────────────────────────────────────────── --}}
    <div class="row g-3 mb-4">
        {{-- Cabang Aktif --}}
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:52px;height:52px;background:rgba(13,110,253,0.12)">
                        <i class="bi bi-hospital fs-4 text-primary"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Cabang Aktif</div>
                        <div class="fw-bold fs-4 lh-1">{{ $totalCabangAktif }}</div>
                    </div>
                </div>
                @if(Route::has('master.cabang.index') && auth()->user()->can('master.view'))
                <div class="card-footer bg-transparent border-0 pt-0 pb-2">
                    <a href="{{ route('master.cabang.index') }}" class="small text-primary text-decoration-none">
                        Kelola Cabang <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                @endif
            </div>
        </div>

        {{-- Total COA --}}
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:52px;height:52px;background:rgba(25,135,84,0.12)">
                        <i class="bi bi-list-ol fs-4 text-success"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total COA Aktif</div>
                        <div class="fw-bold fs-4 lh-1">{{ number_format($totalCoa) }}</div>
                    </div>
                </div>
                @if(Route::has('master.coa.index') && auth()->user()->can('coa.view'))
                <div class="card-footer bg-transparent border-0 pt-0 pb-2">
                    <a href="{{ route('master.coa.index') }}" class="small text-success text-decoration-none">
                        Lihat COA <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                @endif
            </div>
        </div>

        {{-- Stok Item --}}
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:52px;height:52px;background:rgba(255,193,7,0.15)">
                        <i class="bi bi-boxes fs-4 text-warning"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Item Stok Tersedia</div>
                        <div class="fw-bold fs-4 lh-1">{{ number_format($totalStokItem) }}</div>
                    </div>
                </div>
                @if(Route::has('persediaan.stok') && auth()->user()->can('persediaan.view'))
                <div class="card-footer bg-transparent border-0 pt-0 pb-2">
                    <a href="{{ route('persediaan.stok') }}" class="small text-warning text-decoration-none">
                        Lihat Stok <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                @endif
            </div>
        </div>

        {{-- Transaksi Bulan Ini --}}
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:52px;height:52px;background:rgba(13,202,240,0.12)">
                        <i class="bi bi-journal-check fs-4 text-info"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Jurnal {{ $bulanIni }}</div>
                        <div class="fw-bold fs-4 lh-1">{{ number_format($transaksibulanIni) }}</div>
                    </div>
                </div>
                @if(Route::has('akuntansi.jurnal') && auth()->user()->can('jurnal.view'))
                <div class="card-footer bg-transparent border-0 pt-0 pb-2">
                    <a href="{{ route('akuntansi.jurnal') }}" class="small text-info text-decoration-none">
                        Lihat Jurnal <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ── Alert Stok Minimum ──────────────────────────────────────────── --}}
    @if($stokMinimum->isNotEmpty())
    <div class="alert alert-warning border-start border-4 border-warning shadow-sm mb-4">
        <div class="d-flex align-items-start gap-2">
            <i class="bi bi-exclamation-triangle-fill fs-5 mt-1 flex-shrink-0"></i>
            <div class="flex-grow-1">
                <strong>Perhatian: Stok di Bawah Minimum</strong>
                <div class="small mt-1">
                    {{ $stokMinimum->count() }} item stok perlu segera diisi ulang:
                </div>
                <div class="mt-2 d-flex flex-wrap gap-1">
                    @foreach($stokMinimum->take(5) as $s)
                        <span class="badge bg-warning text-dark">
                            {{ $s->barang?->nama ?? 'N/A' }}
                            ({{ number_format($s->qty, 0) }} / min {{ number_format($s->barang?->min_stok ?? 0, 0) }})
                        </span>
                    @endforeach
                    @if($stokMinimum->count() > 5)
                        <span class="badge bg-secondary">+{{ $stokMinimum->count() - 5 }} lainnya</span>
                    @endif
                </div>
            </div>
            @if(Route::has('persediaan.stok') && auth()->user()->can('persediaan.view'))
            <a href="{{ route('persediaan.stok') }}" class="btn btn-sm btn-warning text-dark flex-shrink-0">
                <i class="bi bi-boxes me-1"></i>Cek Stok
            </a>
            @endif
        </div>
    </div>
    @endif

    {{-- ── Tabel Ringkasan: Jurnal & Kasir ───────────────────────────── --}}
    <div class="row g-3">

        {{-- 5 Jurnal Terbaru --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
                    <h6 class="mb-0 fw-semibold">
                        <i class="bi bi-journal-text text-primary me-2"></i>Jurnal Terbaru
                    </h6>
                    @can('jurnal.view')
                    <a href="{{ route('akuntansi.jurnal') }}" class="btn btn-sm btn-outline-primary">
                        Semua <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                    @endcan
                </div>
                <div class="card-body p-0">
                    @if($jurnalTerbaru->isEmpty())
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-journal fs-2 d-block mb-2"></i>
                            Belum ada jurnal bulan ini
                        </div>
                    @else
                    <div class="table-responsive">
                        <table class="table table-hover table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">No. Jurnal</th>
                                    <th>Tanggal</th>
                                    <th>Cabang</th>
                                    <th class="text-end pe-3">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($jurnalTerbaru as $j)
                                <tr>
                                    <td class="ps-3 fw-semibold font-monospace small text-nowrap">
                                        {{ $j->no_jurnal }}
                                    </td>
                                    <td class="small text-nowrap">
                                        {{ $j->tgl?->format('d/m/Y') }}
                                    </td>
                                    <td class="small">
                                        <span class="badge bg-primary bg-opacity-10 text-primary">
                                            {{ $j->cabang?->kode ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="text-end pe-3 small font-monospace text-nowrap">
                                        Rp {{ number_format((float)($j->total_debit ?? 0), 0, ',', '.') }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- 5 Kasir Terbaru --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
                    <h6 class="mb-0 fw-semibold">
                        <i class="bi bi-cash-register text-success me-2"></i>Kasir Terbaru
                    </h6>
                    @can('kasir.view')
                    <a href="{{ route('kasir.index') }}" class="btn btn-sm btn-outline-success">
                        Semua <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                    @endcan
                </div>
                <div class="card-body p-0">
                    @if($kasirTerbaru->isEmpty())
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-cash-register fs-2 d-block mb-2"></i>
                            Belum ada transaksi kasir hari ini
                        </div>
                    @else
                    <div class="table-responsive">
                        <table class="table table-hover table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">No. Transaksi</th>
                                    <th>Tanggal</th>
                                    <th>Pasien</th>
                                    <th class="text-end pe-3">Tagihan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($kasirTerbaru as $k)
                                <tr>
                                    <td class="ps-3 fw-semibold font-monospace small text-nowrap">
                                        {{ $k->no_transaksi }}
                                    </td>
                                    <td class="small text-nowrap">
                                        {{ $k->tgl?->format('d/m/Y') }}
                                    </td>
                                    <td class="small text-truncate" style="max-width:120px" title="{{ $k->nama_pasien }}">
                                        {{ $k->nama_pasien }}
                                    </td>
                                    <td class="text-end pe-3 small font-monospace text-nowrap">
                                        Rp {{ number_format((float)$k->total_tagihan, 0, ',', '.') }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
                @if($kasirTerbaru->isNotEmpty())
                <div class="card-footer bg-light border-top small text-muted d-flex justify-content-between">
                    <span>Total Kasir {{ $bulanIni }}:</span>
                    <span class="fw-bold text-success">
                        Rp {{ number_format((float)$totalKasirBulanIni, 0, ',', '.') }}
                    </span>
                </div>
                @endif
            </div>
        </div>

    </div>
</div>
