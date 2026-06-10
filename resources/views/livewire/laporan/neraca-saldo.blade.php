
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-balance-scale text-primary me-2"></i>Neraca Saldo
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Neraca Saldo</li>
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
                    <label class="form-label small mb-1">Per Tanggal</label>
                    <input type="date" wire:model="tgl" class="form-control form-control-sm">
                    @error('tgl') <div class="text-danger small">{{ $message }}</div> @enderror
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
            <h6 class="mb-0 fw-bold">
                Neraca Saldo per {{ \Carbon\Carbon::parse($data['tgl'])->format('d F Y') }}
                {{ $data['cabang_id'] ? '— ' . optional(\App\Models\Cabang::find($data['cabang_id']))->nama : '(Konsolidasi)' }}
            </h6>
            <div class="text-muted small">
                Total Debit: <strong>Rp {{ number_format($data['total_debit'], 0, ',', '.') }}</strong>
                &nbsp;|&nbsp;
                Total Kredit: <strong>Rp {{ number_format($data['total_kredit'], 0, ',', '.') }}</strong>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode Akun</th>
                            <th>Nama Akun</th>
                            <th>Tipe</th>
                            <th class="text-end">Total Debit</th>
                            <th class="text-end">Total Kredit</th>
                            <th class="text-end">Saldo</th>
                            <th class="text-center">Saldo Normal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $grupSebelumnya = ''; @endphp
                        @foreach($data['akun'] as $akun)
                        @php
                            $grupBaru = substr($akun['kode_akun'], 0, 1);
                            $labelGrup = match($grupBaru) {
                                '1' => 'ASET',
                                '2' => 'KEWAJIBAN',
                                '3' => 'MODAL',
                                '4' => 'PENDAPATAN',
                                '5' => 'HARGA POKOK',
                                '6' => 'BEBAN OPERASIONAL',
                                '7' => 'NON-OPERASIONAL',
                                default => 'LAINNYA'
                            };
                        @endphp
                        @if($grupBaru !== $grupSebelumnya)
                        <tr class="table-secondary">
                            <td colspan="7" class="fw-bold small py-1 px-3">{{ $labelGrup }}</td>
                        </tr>
                        @php $grupSebelumnya = $grupBaru; @endphp
                        @endif
                        <tr>
                            <td><code>{{ $akun['kode_akun'] }}</code></td>
                            <td>{{ $akun['nama_akun'] }}</td>
                            <td><span class="badge bg-light text-dark border small">{{ $akun['tipe'] }}</span></td>
                            <td class="text-end">{{ number_format($akun['total_debit'], 0, ',', '.') }}</td>
                            <td class="text-end">{{ number_format($akun['total_kredit'], 0, ',', '.') }}</td>
                            <td class="text-end fw-semibold {{ $akun['saldo'] < 0 ? 'text-danger' : '' }}">
                                {{ number_format(abs($akun['saldo']), 0, ',', '.') }}
                                {{ $akun['saldo'] < 0 ? '(-)' : '' }}
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $akun['saldo_normal'] === 'D' ? 'bg-primary' : 'bg-success' }}">
                                    {{ $akun['saldo_normal'] }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-dark">
                        <tr>
                            <td colspan="3" class="fw-bold">TOTAL</td>
                            <td class="text-end fw-bold">Rp {{ number_format($data['total_debit'], 0, ',', '.') }}</td>
                            <td class="text-end fw-bold">Rp {{ number_format($data['total_kredit'], 0, ',', '.') }}</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    @endif
