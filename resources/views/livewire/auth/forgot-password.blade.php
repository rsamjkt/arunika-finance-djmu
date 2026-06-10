<div class="card login-card">
    {{-- Header brand --}}
    <div class="login-brand">
        <div class="logo"><i class="bi bi-hospital-fill"></i></div>
        <h4>DJMU Finance</h4>
        <small>PT Diatrans Japindo Mitra Utama</small>
    </div>

    <div class="login-body">
        {{-- Judul halaman --}}
        <h6 class="fw-bold mb-1">Lupa Password?</h6>
        <p class="text-muted small mb-3">
            Masukkan alamat email Anda dan kami akan mengirimkan tautan untuk mengatur ulang password.
        </p>

        {{-- Status sukses: tautan berhasil dikirim --}}
        @if ($sent)
            <div class="alert alert-success py-2 mb-3">
                <i class="bi bi-envelope-check me-1"></i>
                Tautan reset password telah dikirim ke email Anda. Silakan cek inbox atau folder spam.
            </div>
        @endif

        <form wire:submit="sendLink">
            {{-- Email --}}
            <div class="mb-4">
                <label for="email" class="form-label fw-semibold">Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input
                        type="email"
                        id="email"
                        wire:model="email"
                        class="form-control @error('email') is-invalid @enderror"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="email@djmu.co.id"
                    >
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            {{-- Tombol kirim dengan indikator loading --}}
            <button
                type="submit"
                class="btn btn-login btn-primary w-100 text-white fw-semibold py-2"
                wire:loading.attr="disabled"
                wire:loading.class="opacity-75"
                @if($sent) disabled @endif
            >
                <span wire:loading.remove>
                    <i class="bi bi-send me-2"></i>Kirim Tautan Reset
                </span>
                <span wire:loading>
                    <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Mengirim...
                </span>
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
