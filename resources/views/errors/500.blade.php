<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>500 — Kesalahan Server | DJMU Finance</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body {
            background: linear-gradient(135deg, #2d1a35 0%, #6f1b0d 100%);
            min-height: 100vh;
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center">
    <div class="container text-center" style="max-width: 500px;">
        <i class="bi bi-exclamation-circle text-danger" style="font-size: 4rem;"></i>
        <h2 class="text-white fw-bold mt-3 mb-2">Kesalahan Server</h2>
        <p class="text-white-50 mb-4">
            Terjadi kesalahan internal pada server. Tim teknis telah diberitahu.
            Silakan coba beberapa saat lagi.
        </p>
        <div class="d-flex justify-content-center gap-3">
            @auth
            <a href="{{ route('dashboard') }}" class="btn btn-danger px-4">
                <i class="bi bi-speedometer2 me-2"></i>Ke Dashboard
            </a>
            @endauth
            <button onclick="location.reload()" class="btn btn-outline-light px-4">
                <i class="bi bi-arrow-clockwise me-2"></i>Coba Lagi
            </button>
        </div>
        <div class="mt-5 text-white-50 small">
            <i class="bi bi-hospital me-1"></i>DJMU Finance — PT Diatrans Japindo Mitra Utama
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
