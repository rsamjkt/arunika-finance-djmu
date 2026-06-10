
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-graph-up text-success me-2"></i>Laporan Laba Rugi
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Laba Rugi</li>
                </ol>
            </nav>
        </div>
    </div>

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible" role="alert">
        <i class="bi bi-x-circle me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    {{-- Filter --}}
    <div class="card shadow-sm mb-4">
        <div class="card-body py-2">
            <div class="row g-2 align-items-end">
                <div class="col-auto">
                    <label class="form-label small mb-1">Periode</label>
                    <input type="month" wire:model="periode" class="form-control form-control-sm">
                    @error('periode') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>
                <div class="col-auto">
                    <label class="form-label small mb-1">Cabang</label>
                    <select wire:model="cabangId" class="form-select form-select-sm">
                        <option value="">Semua Cabang (Konsolidasi)</option>
                        @foreach($cabangList as $c)
                        <option value="{{ $c->id }}">{{ $c->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <button wire:click="tampilkan" wire:loading.attr="disabled" class="btn btn-success btn-sm">
                        <span wire:loading.remove><i class="bi bi-search me-1"></i>Tampilkan</span>
                        <span wire:loading><span class="spinner-border spinner-border-sm me-1"></span>Memuat...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    @if($data !== null)
    @php
        $judulCabang = $data['cabang_id']
            ? optional(\App\Models\Cabang::find($data['cabang_id']))->nama
            : 'Konsolidasi Semua Cabang';
        [$thn, $bln] = explode('-', $data['periode']);
        $judulPeriode = \Carbon\Carbon::createFromDate($thn, $bln, 1)->translatedFormat('F Y');
    @endphp

    <div class="card shadow-sm">
        <div class="card-header text-center">
            <div class="fw-bold">PT DJMU — LAPORAN LABA RUGI</div>
            <div class="small">{{ $judulCabang }}</div>
            <div class="small text-muted">Periode: {{ $judulPeriode }}</div>
        </div>
        <div class="card-body">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    {{-- Pendapatan --}}
                    <h6 class="fw-bold border-bottom pb-1 mb-2">I. PENDAPATAN</h6>
                    @foreach($data['pendapatan'] as $akun)
                    <div class="d-flex justify-content-between mb-1">
                        <span class="ms-3 small">{{ $akun['kode_akun'] }} — {{ $akun['nama_akun'] }}</span>
                        <span class="small">Rp {{ number_format($akun['saldo_bersih'], 0, ',', '.') }}</span>
                    </div>
                    @endforeach
                    <div class="d-flex justify-content-between fw-bold border-top pt-1 mt-1 mb-3">
                        <span>Total Pendapatan</span>
                        <span>Rp {{ number_format($data['total_pendapatan'], 0, ',', '.') }}</span>
                    </div>

                    {{-- HPP --}}
                    <h6 class="fw-bold border-bottom pb-1 mb-2">II. HARGA POKOK PENJUALAN</h6>
                    @foreach($data['hpp'] as $akun)
                    <div class="d-flex justify-content-between mb-1">
                        <span class="ms-3 small">{{ $akun['kode_akun'] }} — {{ $akun['nama_akun'] }}</span>
                        <span class="small">(Rp {{ number_format($akun['saldo_bersih'], 0, ',', '.') }})</span>
                    </div>
                    @endforeach
                    <div class="d-flex justify-content-between fw-bold border-top pt-1 mt-1 mb-3">
                        <span>Total HPP</span>
                        <span>(Rp {{ number_format($data['total_hpp'], 0, ',', '.') }})</span>
                    </div>

                    {{-- Laba Kotor --}}
                    <div class="d-flex justify-content-between fw-bold bg-light rounded px-3 py-2 mb-3">
                        <span>LABA KOTOR</span>
                        <span class="{{ $data['laba_kotor'] >= 0 ? 'text-success' : 'text-danger' }}">
                            Rp {{ number_format($data['laba_kotor'], 0, ',', '.') }}
                        </span>
                    </div>

                    {{-- Beban Operasional --}}
                    <h6 class="fw-bold border-bottom pb-1 mb-2">III. BEBAN OPERASIONAL</h6>
                    @foreach($data['beban_operasional'] as $akun)
                    <div class="d-flex justify-content-between mb-1">
                        <span class="ms-3 small">{{ $akun['kode_akun'] }} — {{ $akun['nama_akun'] }}</span>
                        <span class="small">(Rp {{ number_format($akun['saldo_bersih'], 0, ',', '.') }})</span>
                    </div>
                    @endforeach

                    {{-- Beban Lain --}}
                    @if(!empty($data['beban_lain']))
                    <h6 class="fw-bold border-bottom pb-1 mb-2 mt-3">IV. PENDAPATAN / BEBAN LAIN</h6>
                    @foreach($data['beban_lain'] as $akun)
                    <div class="d-flex justify-content-between mb-1">
                        <span class="ms-3 small">{{ $akun['kode_akun'] }} — {{ $akun['nama_akun'] }}</span>
                        <span class="small">(Rp {{ number_format($akun['saldo_bersih'], 0, ',', '.') }})</span>
                    </div>
                    @endforeach
                    @endif

                    <div class="d-flex justify-content-between fw-bold border-top pt-1 mt-1 mb-3">
                        <span>Total Beban</span>
                        <span>(Rp {{ number_format($data['total_beban'], 0, ',', '.') }})</span>
                    </div>

                    {{-- Laba Bersih --}}
                    <div class="d-flex justify-content-between fw-bold fs-5 bg-{{ $data['laba_bersih'] >= 0 ? 'success' : 'danger' }} bg-opacity-10 rounded px-3 py-2 border border-{{ $data['laba_bersih'] >= 0 ? 'success' : 'danger' }}">
                        <span>{{ $data['laba_bersih'] >= 0 ? 'LABA BERSIH' : 'RUGI BERSIH' }}</span>
                        <span class="text-{{ $data['laba_bersih'] >= 0 ? 'success' : 'danger' }}">
                            Rp {{ number_format(abs($data['laba_bersih']), 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
