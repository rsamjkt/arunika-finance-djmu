
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-journal-bookmark text-primary me-2"></i>Buku Besar
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Buku Besar</li>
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
                <div class="col-md-3">
                    <label class="form-label small mb-1">Akun <span class="text-danger">*</span></label>
                    <select wire:model="coaId" class="form-select form-select-sm @error('coaId') is-invalid @enderror">
                        <option value="">-- Pilih Akun --</option>
                        @foreach($coaList as $coa)
                        <option value="{{ $coa->id }}">{{ $coa->kode_akun }} — {{ $coa->nama_akun }}</option>
                        @endforeach
                    </select>
                    @error('coaId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-auto">
                    <label class="form-label small mb-1">Periode Awal</label>
                    <input type="month" wire:model="periodeAwal" class="form-control form-control-sm @error('periodeAwal') is-invalid @enderror">
                    @error('periodeAwal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-auto">
                    <label class="form-label small mb-1">Periode Akhir</label>
                    <input type="month" wire:model="periodeAkhir" class="form-control form-control-sm @error('periodeAkhir') is-invalid @enderror">
                    @error('periodeAkhir') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-auto">
                    <label class="form-label small mb-1">Cabang</label>
                    <select wire:model="cabangId" class="form-select form-select-sm">
                        <option value="">Semua Cabang</option>
                        @foreach($cabangList as $c)
                        <option value="{{ $c->id }}">{{ $c->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <button wire:click="tampilkan" wire:loading.attr="disabled" class="btn btn-primary btn-sm">
                        <span wire:loading.remove><i class="bi bi-search me-1"></i>Tampilkan</span>
                        <span wire:loading><span class="spinner-border spinner-border-sm me-1"></span>Memuat...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    @if($data !== null)
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h6 class="mb-0 fw-bold">
                    <code>{{ $data['kode_akun'] }}</code> — {{ $data['nama_akun'] }}
                </h6>
                <small class="text-muted">
                    Periode: {{ $data['periode_awal'] }} s.d. {{ $data['periode_akhir'] }}
                    {{ $data['cabang_id'] ? '| ' . optional(\App\Models\Cabang::find($data['cabang_id']))->nama : '| Semua Cabang' }}
                    | Saldo Normal: <strong>{{ $data['saldo_normal'] }}</strong>
                </small>
            </div>
            <div class="text-end">
                <div class="small text-muted">Saldo Awal</div>
                <div class="fw-bold">Rp {{ number_format($data['saldo_awal'], 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>No Jurnal</th>
                            <th>Deskripsi</th>
                            <th>Memo</th>
                            <th class="text-end">Debit</th>
                            <th class="text-end">Kredit</th>
                            <th class="text-end">Saldo</th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- Saldo Awal --}}
                        <tr class="table-secondary">
                            <td colspan="6" class="small fw-semibold">Saldo Awal (s.d. sebelum {{ $data['periode_awal'] }})</td>
                            <td class="text-end fw-semibold">Rp {{ number_format($data['saldo_awal'], 0, ',', '.') }}</td>
                        </tr>

                        @forelse($data['mutasi'] as $m)
                        <tr>
                            <td class="small">{{ \Carbon\Carbon::parse($m['tgl'])->format('d/m/Y') }}</td>
                            <td class="small"><a href="#" class="text-decoration-none">{{ $m['no_jurnal'] }}</a></td>
                            <td class="small">{{ $m['deskripsi'] }}</td>
                            <td class="small text-muted">{{ $m['memo'] ?? '-' }}</td>
                            <td class="text-end small">{{ $m['debit'] > 0 ? number_format($m['debit'], 0, ',', '.') : '-' }}</td>
                            <td class="text-end small">{{ $m['kredit'] > 0 ? number_format($m['kredit'], 0, ',', '.') : '-' }}</td>
                            <td class="text-end small fw-semibold {{ $m['saldo'] < 0 ? 'text-danger' : '' }}">
                                Rp {{ number_format(abs($m['saldo']), 0, ',', '.') }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-3 small">
                                Tidak ada mutasi dalam periode ini.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-dark">
                        <tr>
                            <td colspan="6" class="fw-bold">SALDO AKHIR</td>
                            <td class="text-end fw-bold">Rp {{ number_format($data['saldo_akhir'], 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    @endif
