<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Login' }} — DJMU Finance</title>

    {{-- Bootstrap 5 CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    {{-- Bootstrap Icons --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    {{-- Livewire Styles --}}
    @livewireStyles

    <style>
        /* ── Background gradien profesional ─────────────────── */
        body {
            background: linear-gradient(135deg, #1a2035 0%, #0d6efd 100%);
            min-height: 100vh;
        }

        /* ── Kartu login ─────────────────────────────────────── */
        .login-card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }

        /* ── Header kartu dengan gradien ─────────────────────── */
        .login-brand {
            background: linear-gradient(135deg, #0d6efd, #0099ff);
            color: white;
            padding: 2.5rem;
            text-align: center;
        }
        .login-brand .logo {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }
        .login-brand h4 {
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
        .login-brand small {
            opacity: 0.8;
            font-size: 0.8rem;
        }

        /* ── Body kartu ──────────────────────────────────────── */
        .login-body {
            padding: 2rem;
            background: #fff;
        }

        /* ── Input focus state ───────────────────────────────── */
        .form-control:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.2);
        }

        /* ── Tombol login dengan gradien ─────────────────────── */
        .btn-login {
            background: linear-gradient(135deg, #0d6efd, #0099ff);
            border: none;
            padding: 0.75rem;
            font-weight: 600;
            font-size: 1rem;
            border-radius: 8px;
            transition: opacity 0.2s;
        }
        .btn-login:hover {
            opacity: 0.9;
        }

        /* ── Input group icon di kiri ────────────────────────── */
        .input-group-text {
            background: #f8f9fa;
            border-right: none;
            color: #6c757d;
        }
        .input-group .form-control {
            border-left: none;
        }
        .input-group .form-control:not(:first-child) {
            border-left: none;
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center py-4">
    <div class="container" style="max-width: 420px;">
        {{ $slot }}
    </div>

    {{-- Bootstrap 5 JS --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    {{-- Livewire Scripts --}}
    @livewireScripts
</body>
</html>
