<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 — Halaman Tidak Ditemukan | DJMU Finance</title>

    {{-- Bootstrap 5 CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    {{-- Bootstrap Icons --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body {
            background: linear-gradient(135deg, #1a2035 0%, #0d3a7a 100%);
            min-height: 100vh;
        }
        .error-code {
            font-size: 8rem;
            font-weight: 900;
            line-height: 1;
            color: rgba(255, 255, 255, 0.08);
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -60%);
            pointer-events: none;
            user-select: none;
        }
        .error-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            backdrop-filter: blur(10px);
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center">
    <div class="container" style="max-width: 500px;">
        <div class="text-center position-relative py-5">
            <span class="error-code">404</span>

            {{-- Ikon --}}
            <div class="mb-4">
                <i class="bi bi-map text-primary" style="font-size: 4rem;"></i>
            </div>

            {{-- Pesan --}}
            <h2 class="text-white fw-bold mb-2">Halaman Tidak Ditemukan</h2>
            <p class="text-white-50 mb-4">
                Halaman yang Anda cari tidak ada atau telah dipindahkan.
                Periksa kembali URL atau kembali ke dashboard.
            </p>

            {{-- Tombol aksi --}}
            <div class="d-flex justify-content-center gap-3 flex-wrap">
                @auth
                <a href="{{ route('dashboard') }}" class="btn btn-primary px-4">
                    <i class="bi bi-speedometer2 me-2"></i>Ke Dashboard
                </a>
                @else
                <a href="{{ route('login') }}" class="btn btn-primary px-4">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Login
                </a>
                @endauth
                <button onclick="history.back()" class="btn btn-outline-light px-4">
                    <i class="bi bi-arrow-left me-2"></i>Kembali
                </button>
            </div>

            {{-- Identitas --}}
            <div class="mt-5 text-white-50 small">
                <i class="bi bi-hospital me-1"></i>DJMU Finance — PT Diatrans Japindo Mitra Utama
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
