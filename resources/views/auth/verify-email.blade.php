<x-guest-layout>
<div class="card login-card">
    {{-- Header brand --}}
    <div class="login-brand">
        <div class="logo"><i class="bi bi-envelope-check"></i></div>
        <h4>DJMU Finance</h4>
        <small>Verifikasi Email</small>
    </div>

    <div class="login-body">
        <h6 class="fw-bold mb-1">Verifikasi Email Anda</h6>
        <p class="text-muted small mb-3">
            Terima kasih telah mendaftar! Sebelum memulai, harap verifikasi alamat email Anda
            dengan mengklik tautan yang baru saja kami kirimkan. Jika belum menerima email,
            kami akan dengan senang hati mengirimkannya kembali.
        </p>

        {{-- Status tautan terkirim --}}
        @if (session('status') == 'verification-link-sent')
            <div class="alert alert-success py-2 mb-3">
                <i class="bi bi-check-circle me-1"></i>
                Tautan verifikasi baru telah dikirim ke alamat email yang Anda daftarkan.
            </div>
        @endif

        {{-- Tombol kirim ulang --}}
        <form method="POST" action="{{ route('verification.send') }}" class="mb-3">
            @csrf
            <button type="submit" class="btn btn-login btn-primary w-100 text-white">
                <i class="bi bi-send me-2"></i>Kirim Ulang Email Verifikasi
            </button>
        </form>

        {{-- Tombol logout --}}
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline-secondary w-100">
                <i class="bi bi-box-arrow-right me-2"></i>Keluar
            </button>
        </form>
    </div>
</div>
</x-guest-layout>
