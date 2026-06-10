<x-guest-layout>
<div class="card login-card">
    {{-- Header brand --}}
    <div class="login-brand">
        <div class="logo"><i class="bi bi-hospital"></i></div>
        <h4>DJMU Finance</h4>
        <small>PT Diatrans Japindo Mitra Utama</small>
    </div>

    <div class="login-body">
        {{-- Judul halaman --}}
        <h6 class="fw-bold mb-1">Lupa Password?</h6>
        <p class="text-muted small mb-3">
            Masukkan alamat email Anda dan kami akan mengirimkan tautan untuk mengatur ulang password.
        </p>

        {{-- Status sukses (tautan terkirim) --}}
        @if (session('status'))
            <div class="alert alert-success py-2 mb-3">
                <i class="bi bi-envelope-check me-1"></i>{{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}">
            @csrf

            {{-- Email --}}
            <div class="mb-4">
                <label for="email" class="form-label fw-semibold">Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control @error('email') is-invalid @enderror"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        placeholder="email@djmu.co.id"
                    >
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            {{-- Tombol kirim --}}
            <button type="submit" class="btn btn-login btn-primary w-100 text-white">
                <i class="bi bi-send me-2"></i>Kirim Tautan Reset
            </button>
        </form>

        {{-- Kembali ke login --}}
        <div class="text-center mt-3">
            <a href="{{ route('login') }}" class="small text-primary text-decoration-none">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke halaman login
            </a>
        </div>
    </div>
</div>
</x-guest-layout>
