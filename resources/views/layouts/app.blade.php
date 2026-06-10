<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ isset($title) ? $title . ' — ' : '' }}DJMU Finance</title>

    {{-- Bootstrap 5 CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    {{-- Bootstrap Icons --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    {{-- Livewire Styles --}}
    @livewireStyles

    <style>
        /* ── Sidebar ──────────────────────────────────────── */
        #sidebar {
            width: 260px;
            min-height: 100vh;
            background: #1a2035;
            transition: width 0.25s ease;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
        }
        #sidebar .nav-link {
            color: #adb5bd;
            padding: 0.55rem 1rem;
            font-size: 0.875rem;
            border-radius: 6px;
            margin: 1px 8px;
        }
        #sidebar .nav-link:hover { color: #fff; background: rgba(255,255,255,0.08); }
        #sidebar .nav-link.active { color: #fff; background: #0d6efd; }
        #sidebar .nav-link i { width: 20px; text-align: center; margin-right: 8px; }
        #sidebar .sidebar-brand {
            background: #111827;
            padding: 1rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        #sidebar .sidebar-section {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #6c757d;
            padding: 0.75rem 1rem 0.25rem;
            font-weight: 600;
        }
        /* ── Konten Utama ─────────────────────────────────── */
        #main-content { flex: 1; min-width: 0; background: #f8f9fa; }
        .navbar-top { background: #fff; border-bottom: 1px solid #dee2e6; height: 60px; }
        /* ── Responsive Sidebar ───────────────────────────── */
        @media (max-width: 768px) {
            #sidebar { position: fixed; left: -260px; top: 0; z-index: 1045; transition: left 0.3s ease; }
            #sidebar.show { left: 0; }
            .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1044; }
            .sidebar-overlay.show { display: block; }
        }
        /* ── Dropdown Submenu Sidebar ─────────────────────── */
        #sidebar .collapse-toggle::after {
            content: '\F285'; font-family: 'Bootstrap Icons';
            margin-left: auto; font-size: 0.75rem; transition: transform 0.2s;
        }
        #sidebar .collapse-toggle[aria-expanded="true"]::after { transform: rotate(90deg); }
        #sidebar .submenu .nav-link { padding-left: 2.5rem; font-size: 0.8125rem; }
    </style>
</head>
<body>
<div class="d-flex">
    {{-- ── SIDEBAR ─────────────────────────────────────────── --}}
    <nav id="sidebar">
        <div class="sidebar-brand d-flex align-items-center gap-2">
            <i class="bi bi-activity text-primary fs-5"></i>
            <div>
                <div class="text-white fw-bold" style="font-size:.9rem; line-height:1.2">DJMU Finance</div>
                <div class="text-secondary" style="font-size:.7rem">PT Diatrans Japindo Mitra Utama</div>
            </div>
        </div>
        <div class="mt-2 pb-4">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                </li>
            </ul>

            @canany(['jurnal.view', 'coa.view'])
            <div class="sidebar-section">Akuntansi</div>
            <ul class="nav flex-column">
                @can('jurnal.view')
                <li class="nav-item">
                    <a href="#menuJurnal" class="nav-link collapse-toggle d-flex align-items-center"
                       data-bs-toggle="collapse"
                       aria-expanded="{{ request()->routeIs('akuntansi.*') ? 'true' : 'false' }}">
                        <i class="bi bi-journal-text"></i> Jurnal
                    </a>
                    <div id="menuJurnal" class="collapse submenu {{ request()->routeIs('akuntansi.*') ? 'show' : '' }}">
                        <ul class="nav flex-column">
                            <li>
                                <a href="{{ route('akuntansi.jurnal') }}"
                                   class="nav-link {{ request()->routeIs('akuntansi.jurnal') ? 'active' : '' }}">
                                    Daftar Jurnal
                                </a>
                            </li>
                            @can('jurnal.create')
                            <li>
                                <a href="{{ route('akuntansi.jurnal.buat') }}"
                                   class="nav-link {{ request()->routeIs('akuntansi.jurnal.buat') ? 'active' : '' }}">
                                    Buat Jurnal
                                </a>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </li>
                @endcan
                @can('coa.view')
                <li class="nav-item">
                    <a href="{{ route('master.coa.index') }}" class="nav-link {{ request()->routeIs('master.coa.*') ? 'active' : '' }}">
                        <i class="bi bi-list-ol"></i> Bagan Akun (COA)
                    </a>
                </li>
                @endcan
                @can('closing.view')
                <li class="nav-item">
                    <a href="#" class="nav-link"><i class="bi bi-lock"></i> Periode & Closing</a>
                </li>
                @endcan
            </ul>
            @endcanany

            @canany(['kasir.view', 'piutang.view'])
            <div class="sidebar-section">Kasir</div>
            <ul class="nav flex-column">
                @can('kasir.view')
                <li class="nav-item">
                    <a href="{{ route('kasir.index') }}"
                       class="nav-link {{ request()->routeIs('kasir.*') ? 'active' : '' }}">
                        <i class="bi bi-cash-register"></i> Kasir Harian
                    </a>
                </li>
                @endcan
                @can('piutang.view')
                <li class="nav-item">
                    <a href="{{ route('piutang.index') }}"
                       class="nav-link {{ request()->routeIs('piutang.*') ? 'active' : '' }}">
                        <i class="bi bi-receipt"></i> Piutang Pasien
                    </a>
                </li>
                @endcan
            </ul>
            @endcanany

            @canany(['pembelian.view', 'hutang.view'])
            <div class="sidebar-section">Pembelian</div>
            <ul class="nav flex-column">
                @can('pembelian.view')
                <li class="nav-item">
                    <a href="{{ route('pembelian.po') }}"
                       class="nav-link {{ request()->routeIs('pembelian.po') ? 'active' : '' }}">
                        <i class="bi bi-cart3"></i> Purchase Order
                    </a>
                </li>
                @endcan
                @can('hutang.view')
                <li class="nav-item">
                    <a href="{{ route('pembelian.hutang') }}"
                       class="nav-link {{ request()->routeIs('pembelian.hutang*') ? 'active' : '' }}">
                        <i class="bi bi-wallet2"></i> Hutang Usaha
                    </a>
                </li>
                @endcan
            </ul>
            @endcanany

            @can('persediaan.view')
            <div class="sidebar-section">Persediaan</div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a href="{{ route('persediaan.stok') }}"
                       class="nav-link {{ request()->routeIs('persediaan.stok') ? 'active' : '' }}">
                        <i class="bi bi-boxes"></i> Stok Barang
                    </a>
                </li>
                @can('persediaan.transfer')
                <li class="nav-item">
                    <a href="{{ route('persediaan.transfer') }}"
                       class="nav-link {{ request()->routeIs('persediaan.transfer') ? 'active' : '' }}">
                        <i class="bi bi-arrow-left-right"></i> Transfer Gudang
                    </a>
                </li>
                @endcan
                @can('persediaan.serah_terima')
                <li class="nav-item">
                    <a href="{{ route('persediaan.serah_terima') }}"
                       class="nav-link {{ request()->routeIs('persediaan.serah_terima') ? 'active' : '' }}">
                        <i class="bi bi-clipboard-check"></i> Serah Terima
                    </a>
                </li>
                @endcan
            </ul>
            @endcan

            @can('aset.view')
            <div class="sidebar-section">Aset Tetap</div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a href="{{ route('aset.index') }}"
                       class="nav-link {{ request()->routeIs('aset.index') ? 'active' : '' }}">
                        <i class="bi bi-building"></i> Daftar Aset
                    </a>
                </li>
                @can('aset.penyusutan')
                <li class="nav-item">
                    <a href="{{ route('aset.penyusutan') }}"
                       class="nav-link {{ request()->routeIs('aset.penyusutan') ? 'active' : '' }}">
                        <i class="bi bi-graph-down"></i> Penyusutan
                    </a>
                </li>
                @endcan
            </ul>
            @endcan

            @can('laporan.view')
            <div class="sidebar-section">Laporan</div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a href="{{ route('laporan.neraca_saldo') }}"
                       class="nav-link {{ request()->routeIs('laporan.neraca_saldo') ? 'active' : '' }}">
                        <i class="bi bi-bar-chart-line"></i> Neraca Saldo
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('laporan.lr') }}"
                       class="nav-link {{ request()->routeIs('laporan.lr') ? 'active' : '' }}">
                        <i class="bi bi-graph-up"></i> Laba Rugi
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('laporan.buku_besar') }}"
                       class="nav-link {{ request()->routeIs('laporan.buku_besar') ? 'active' : '' }}">
                        <i class="bi bi-book"></i> Buku Besar
                    </a>
                </li>
            </ul>
            @endcan

            @canany(['khanza.view', 'import.view'])
            <div class="sidebar-section">Integrasi & Import</div>
            <ul class="nav flex-column">
                @can('khanza.rekonsiliasi')
                <li class="nav-item">
                    <a href="{{ route('khanza.rekonsiliasi') }}"
                       class="nav-link {{ request()->routeIs('khanza.*') ? 'active' : '' }}">
                        <i class="bi bi-arrow-repeat"></i> Rekonsiliasi Khanza
                    </a>
                </li>
                @endcan
                @can('import.view')
                <li class="nav-item">
                    <a href="{{ route('import.index') }}"
                       class="nav-link {{ request()->routeIs('import.*') ? 'active' : '' }}">
                        <i class="bi bi-upload"></i> Import Batch
                    </a>
                </li>
                @endcan
            </ul>
            @endcanany

            @can('master.view')
            <div class="sidebar-section">Master Data</div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a href="{{ route('master.cabang.index') }}" class="nav-link {{ request()->routeIs('master.cabang.*') ? 'active' : '' }}">
                        <i class="bi bi-hospital"></i> Cabang
                    </a>
                </li>
                @can('master.manage')
                <li class="nav-item">
                    <a href="{{ route('master.barang.index') }}"
                       class="nav-link {{ request()->routeIs('master.barang.*') ? 'active' : '' }}">
                        <i class="bi bi-capsule"></i> Barang & Obat
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('master.vendor.index') }}"
                       class="nav-link {{ request()->routeIs('master.vendor.*') ? 'active' : '' }}">
                        <i class="bi bi-shop"></i> Vendor / Pemasok
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('master.tarif.index') }}"
                       class="nav-link {{ request()->routeIs('master.tarif.*') ? 'active' : '' }}">
                        <i class="bi bi-tag"></i> Tarif Tindakan
                    </a>
                </li>
                @endcan
            </ul>
            @endcan

            @canany(['sistem.user', 'sistem.role', 'sistem.setting', 'sistem.audit'])
            <div class="sidebar-section">Sistem</div>
            <ul class="nav flex-column">
                @can('sistem.user')
                <li class="nav-item">
                    <a href="{{ route('sistem.pengguna') }}"
                       class="nav-link {{ request()->routeIs('sistem.pengguna') ? 'active' : '' }}">
                        <i class="bi bi-people"></i> Pengguna
                    </a>
                </li>
                @endcan
                @can('sistem.role')
                <li class="nav-item">
                    <a href="#" class="nav-link">
                        <i class="bi bi-shield-check"></i> Role & Permission
                    </a>
                </li>
                @endcan
                @can('sistem.setting')
                <li class="nav-item">
                    <a href="{{ route('sistem.setting') }}"
                       class="nav-link {{ request()->routeIs('sistem.setting') ? 'active' : '' }}">
                        <i class="bi bi-gear"></i> Pengaturan Sistem
                    </a>
                </li>
                @endcan
                @can('sistem.audit')
                <li class="nav-item">
                    <a href="#" class="nav-link">
                        <i class="bi bi-clock-history"></i> Audit Trail
                    </a>
                </li>
                @endcan
            </ul>
            @endcanany
        </div>

        {{-- ── Info user & tombol logout di bawah sidebar ──────── --}}
        @auth
        <div class="border-top border-secondary mt-auto px-2 py-3" style="border-color:rgba(255,255,255,0.1)!important">
            <div class="d-flex align-items-center gap-2 px-2 mb-2">
                <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center flex-shrink-0"
                     style="width:34px;height:34px;font-size:.75rem;font-weight:700;color:#fff">
                    {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                </div>
                <div class="overflow-hidden">
                    <div class="text-white fw-semibold text-truncate" style="font-size:.82rem;line-height:1.2">
                        {{ auth()->user()->name }}
                    </div>
                    <div class="text-secondary text-truncate" style="font-size:.7rem">
                        {{ auth()->user()->email }}
                    </div>
                </div>
            </div>
            <button
                onclick="document.getElementById('logout-form').submit()"
                class="btn btn-sm btn-outline-danger w-100 mt-1"
                style="font-size:.8rem">
                <i class="bi bi-box-arrow-right me-2"></i>Keluar
            </button>
            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
        </div>
        @endauth
    </nav>

    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

    {{-- ── KONTEN UTAMA ──────────────────────────────────────── --}}
    <div id="main-content" class="d-flex flex-column">
        <nav class="navbar navbar-top px-3 d-flex align-items-center">
            <button class="btn btn-sm btn-outline-secondary d-md-none me-2" onclick="toggleSidebar()">
                <i class="bi bi-list fs-5"></i>
            </button>
            <div class="fw-semibold text-dark">{{ $title ?? 'Dashboard' }}</div>
            <div class="ms-auto d-flex align-items-center gap-3">
                @php $cabangAktif = session('cabang_aktif') @endphp
                @if($cabangAktif)
                    <span class="badge bg-info text-dark">
                        <i class="bi bi-hospital me-1"></i>{{ $cabangAktif['nama'] ?? $cabangAktif['kode'] ?? 'Semua' }}
                    </span>
                @endif
                <span class="text-muted small d-none d-lg-inline">
                    {{ \Carbon\Carbon::now()->locale('id')->isoFormat('dddd, D MMM YYYY') }}
                </span>
                @auth
                <div class="dropdown">
                    <button class="btn btn-sm btn-light dropdown-toggle d-flex align-items-center gap-2"
                            type="button" data-bs-toggle="dropdown">
                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center"
                             style="width:30px;height:30px;font-size:.75rem;font-weight:600">
                            {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                        </div>
                        <span class="d-none d-md-inline">{{ auth()->user()->name }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <div class="dropdown-header">
                                <div class="fw-bold">{{ auth()->user()->name }}</div>
                                <small class="text-muted">{{ auth()->user()->email }}</small>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="#"><i class="bi bi-person me-2"></i>Profil</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i>Keluar
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
                @endauth
            </div>
        </nav>

        <main class="flex-grow-1 p-4">
            @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            @endif
            @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-circle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            @endif
            @if(session('warning'))
            <div class="alert alert-warning alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-2"></i>{{ session('warning') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@livewireScripts

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('show');
    document.getElementById('sidebarOverlay').classList.toggle('show');
}
function closeSidebar() {
    document.getElementById('sidebar').classList.remove('show');
    document.getElementById('sidebarOverlay').classList.remove('show');
}
</script>
</body>
</html>
