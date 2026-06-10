<div class="card login-card">
    {{-- Header brand --}}
    <div class="login-brand">
        <div class="logo"><i class="bi bi-hospital-fill"></i></div>
        <h4>DJMU Finance</h4>
        <small>PT Diatrans Japindo Mitra Utama</small>
    </div>

    <div class="login-body">
        {{-- Status sesi (misalnya setelah reset password) --}}
        @if (session('status'))
            <div class="alert alert-success py-2 mb-3">
                <i class="bi bi-check-circle me-1"></i>{{ session('status') }}
            </div>
        @endif

        <form wire:submit="login">
            {{-- Email --}}
            <div class="mb-3">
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
                        autocomplete="username"
                        placeholder="email@djmu.co.id"
                    >
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            {{-- Password --}}
            <div class="mb-3">
                <label for="pwd" class="form-label fw-semibold">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input
                        type="password"
                        id="pwd"
                        wire:model="password"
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

            {{-- Ingat saya & Lupa password --}}
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" wire:model="remember" id="remember">
                    <label class="form-check-label small" for="remember">Ingat saya</label>
                </div>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="small text-primary text-decoration-none">
                        Lupa password?
                    </a>
                @endif
            </div>

            {{-- Tombol submit dengan indikator loading --}}
            <button
                type="submit"
                class="btn btn-login btn-primary w-100 text-white fw-semibold py-2"
                wire:loading.attr="disabled"
                wire:loading.class="opacity-75"
            >
                <span wire:loading.remove>
                    <i class="bi bi-box-arrow-in-right me-2"></i>Masuk
                </span>
                <span wire:loading>
                    <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Memproses...
                </span>
            </button>
        </form>

        {{-- Catatan keamanan --}}
        <div class="text-center mt-3 text-muted small">
            <i class="bi bi-shield-lock me-1"></i>Sistem terlindungi — hanya akses resmi
        </div>
    </div>
</div>

<script>
/**
 * Toggle visibilitas password pada field login.
 */
function togglePwd() {
    const p = document.getElementById('pwd');
    const i = document.getElementById('eye-icon');
    p.type = p.type === 'password' ? 'text' : 'password';
    i.className = p.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
}
</script>
