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
        <h6 class="fw-bold mb-1">Atur Ulang Password</h6>
        <p class="text-muted small mb-3">Masukkan password baru Anda di bawah ini.</p>

        <form method="POST" action="{{ route('password.store') }}">
            @csrf

            {{-- Token reset (tersembunyi) --}}
            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            {{-- Email --}}
            <div class="mb-3">
                <label for="email" class="form-label fw-semibold">Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control @error('email') is-invalid @enderror"
                        value="{{ old('email', $request->email) }}"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="email@djmu.co.id"
                    >
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            {{-- Password baru --}}
            <div class="mb-3">
                <label for="password" class="form-label fw-semibold">Password Baru</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        required
                        autocomplete="new-password"
                        placeholder="Min. 8 karakter"
                    >
                    <button class="btn btn-outline-secondary" type="button" onclick="togglePwd('password', 'eye1')">
                        <i class="bi bi-eye" id="eye1"></i>
                    </button>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            {{-- Konfirmasi password --}}
            <div class="mb-4">
                <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        class="form-control @error('password_confirmation') is-invalid @enderror"
                        required
                        autocomplete="new-password"
                        placeholder="Ulangi password baru"
                    >
                    <button class="btn btn-outline-secondary" type="button" onclick="togglePwd('password_confirmation', 'eye2')">
                        <i class="bi bi-eye" id="eye2"></i>
                    </button>
                    @error('password_confirmation')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            {{-- Tombol simpan --}}
            <button type="submit" class="btn btn-login btn-primary w-100 text-white">
                <i class="bi bi-check-circle me-2"></i>Simpan Password Baru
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

<script>
/**
 * Toggle visibilitas field password tertentu.
 *
 * @param {string} fieldId  ID input password
 * @param {string} iconId   ID ikon mata
 */
function togglePwd(fieldId, iconId) {
    const p = document.getElementById(fieldId);
    const i = document.getElementById(iconId);
    p.type = p.type === 'password' ? 'text' : 'password';
    i.className = p.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
}
</script>
</x-guest-layout>
