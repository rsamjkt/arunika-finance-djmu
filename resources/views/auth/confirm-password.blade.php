<x-guest-layout>
<div class="card login-card">
    {{-- Header brand --}}
    <div class="login-brand">
        <div class="logo"><i class="bi bi-shield-lock"></i></div>
        <h4>DJMU Finance</h4>
        <small>Konfirmasi Keamanan</small>
    </div>

    <div class="login-body">
        <h6 class="fw-bold mb-1">Konfirmasi Password</h6>
        <p class="text-muted small mb-3">
            Ini adalah area aman. Harap konfirmasi password Anda sebelum melanjutkan.
        </p>

        <form method="POST" action="{{ route('password.confirm') }}">
            @csrf

            {{-- Password --}}
            <div class="mb-4">
                <label for="password" class="form-label fw-semibold">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••"
                    >
                    <button class="btn btn-outline-secondary" type="button" onclick="togglePwd()">
                        <i class="bi bi-eye" id="eye-icon"></i>
                    </button>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            {{-- Tombol konfirmasi --}}
            <button type="submit" class="btn btn-login btn-primary w-100 text-white">
                <i class="bi bi-shield-check me-2"></i>Konfirmasi
            </button>
        </form>
    </div>
</div>

<script>
function togglePwd() {
    const p = document.getElementById('password');
    const i = document.getElementById('eye-icon');
    p.type = p.type === 'password' ? 'text' : 'password';
    i.className = p.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
}
</script>
</x-guest-layout>
