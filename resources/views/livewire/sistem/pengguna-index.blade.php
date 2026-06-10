<div>
    {{-- ── Page Header ──────────────────────────────────────────────────────── --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-people me-2 text-primary"></i>Manajemen Pengguna
                <span class="badge bg-secondary ms-2" style="font-size:.75rem" id="user-count-badge">
                    {{ $users->total() }} pengguna
                </span>
            </h4>
            <p class="text-muted small mb-0 mt-1">Kelola akun pengguna dan role akses sistem.</p>
        </div>
        @can('sistem.user')
        <button wire:click="openCreate" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Tambah Pengguna
        </button>
        @endcan
    </div>

    {{-- ── Flash Messages ──────────────────────────────────────────────────── --}}
    @if (session()->has('success'))
        <div class="alert alert-success alert-dismissible fade show py-2">
            <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if (session()->has('warning'))
        <div class="alert alert-warning alert-dismissible fade show py-2">
            <i class="bi bi-exclamation-triangle me-2"></i>{{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show py-2">
            <i class="bi bi-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ── Filter / Search ─────────────────────────────────────────────────── --}}
    <div class="card shadow-sm mb-4">
        <div class="card-body py-2">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text"
                               wire:model.live.debounce.300ms="search"
                               class="form-control"
                               placeholder="Cari nama atau email pengguna…">
                        @if($search)
                        <button class="btn btn-outline-secondary" wire:click="$set('search', '')">
                            <i class="bi bi-x"></i>
                        </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Tabel Pengguna ───────────────────────────────────────────────────── --}}
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" style="width:50px">No</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th class="text-center">Status</th>
                            <th class="text-center pe-3" style="width:180px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                        <tr wire:key="user-{{ $user->id }}">
                            <td class="ps-3 text-muted small">
                                {{ $users->firstItem() + $loop->index }}
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle bg-primary text-white d-flex align-items-center
                                                justify-content-center flex-shrink-0"
                                         style="width:34px;height:34px;font-size:.78rem;font-weight:700">
                                        {{ strtoupper(substr($user->name, 0, 2)) }}
                                    </div>
                                    <span class="fw-semibold">{{ $user->name }}</span>
                                </div>
                            </td>
                            <td class="text-muted small">{{ $user->email }}</td>
                            <td>
                                @forelse ($user->roles as $r)
                                    <span class="badge bg-info text-dark">{{ $r->name }}</span>
                                @empty
                                    <span class="badge bg-secondary">—</span>
                                @endforelse
                            </td>
                            <td class="text-center">
                                @if (! is_null($user->email_verified_at))
                                    <span class="badge bg-success">Aktif</span>
                                @else
                                    <span class="badge bg-danger">Non-aktif</span>
                                @endif
                            </td>
                            <td class="text-center pe-3">
                                <div class="btn-group btn-group-sm">
                                    {{-- Edit --}}
                                    @can('sistem.user')
                                    <button wire:click="openEdit({{ $user->id }})"
                                            class="btn btn-outline-primary"
                                            title="Edit pengguna">
                                        <i class="bi bi-pencil"></i>
                                    </button>

                                    {{-- Toggle aktif --}}
                                    <button wire:click="toggleAktif({{ $user->id }})"
                                            wire:confirm="{{ is_null($user->email_verified_at) ? 'Aktifkan' : 'Nonaktifkan' }} pengguna ini?"
                                            class="btn {{ is_null($user->email_verified_at) ? 'btn-outline-success' : 'btn-outline-warning' }}"
                                            title="{{ is_null($user->email_verified_at) ? 'Aktifkan' : 'Nonaktifkan' }}">
                                        <i class="bi {{ is_null($user->email_verified_at) ? 'bi-toggle-off' : 'bi-toggle-on' }}"></i>
                                    </button>

                                    {{-- Dropdown aksi lain --}}
                                    <div class="dropdown">
                                        <button class="btn btn-outline-secondary dropdown-toggle dropdown-toggle-split"
                                                data-bs-toggle="dropdown">
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <button wire:click="resetPassword({{ $user->id }})"
                                                        wire:confirm="Reset password pengguna '{{ $user->name }}'?"
                                                        class="dropdown-item text-warning">
                                                    <i class="bi bi-key me-2"></i>Reset Password
                                                </button>
                                            </li>
                                            @if ($user->id !== auth()->id())
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <button wire:click="deleteUser({{ $user->id }})"
                                                        wire:confirm="Hapus pengguna '{{ $user->name }}'? Tindakan ini tidak dapat dibatalkan."
                                                        class="dropdown-item text-danger">
                                                    <i class="bi bi-trash me-2"></i>Hapus
                                                </button>
                                            </li>
                                            @endif
                                        </ul>
                                    </div>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-people fs-1 d-block mb-2 opacity-25"></i>
                                @if ($search)
                                    Tidak ada pengguna yang cocok dengan pencarian "<strong>{{ $search }}</strong>".
                                @else
                                    Belum ada data pengguna.
                                @endif
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Pagination --}}
        @if ($users->hasPages())
        <div class="card-footer bg-white d-flex justify-content-between align-items-center py-2">
            <small class="text-muted">
                Menampilkan {{ $users->firstItem() }}–{{ $users->lastItem() }} dari {{ $users->total() }} pengguna
            </small>
            {{ $users->links('pagination::bootstrap-5') }}
        </div>
        @endif
    </div>

    {{-- ── Modal Tambah / Edit Pengguna ────────────────────────────────────── --}}
    @if ($showModal)
    <div class="modal fade show d-block" tabindex="-1" style="background:rgba(0,0,0,.5)" role="dialog">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="bi {{ $editId ? 'bi-pencil-square' : 'bi-person-plus' }} me-2"></i>
                        {{ $editId ? 'Edit Pengguna' : 'Tambah Pengguna Baru' }}
                    </h5>
                    <button type="button" class="btn-close" wire:click="closeModal"></button>
                </div>

                <form wire:submit="save">
                    <div class="modal-body">

                        {{-- Nama --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Nama Lengkap <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   wire:model="nama"
                                   class="form-control @error('nama') is-invalid @enderror"
                                   placeholder="Masukkan nama lengkap">
                            @error('nama')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Email --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Email <span class="text-danger">*</span>
                            </label>
                            <input type="email"
                                   wire:model="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   placeholder="contoh@email.com">
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Password --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Password
                                @if ($editId)
                                    <span class="text-muted fw-normal">(kosongkan jika tidak diubah)</span>
                                @else
                                    <span class="text-danger">*</span>
                                @endif
                            </label>
                            <input type="password"
                                   wire:model="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   placeholder="{{ $editId ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' }}"
                                   autocomplete="new-password">
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Role --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Role <span class="text-danger">*</span>
                            </label>
                            <select wire:model="role"
                                    class="form-select @error('role') is-invalid @enderror">
                                <option value="">— Pilih Role —</option>
                                @foreach ($roles as $r)
                                    <option value="{{ $r }}">{{ $r }}</option>
                                @endforeach
                            </select>
                            @error('role')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Aktif --}}
                        <div class="mb-1">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox"
                                       wire:model="aktif" id="checkAktif">
                                <label class="form-check-label" for="checkAktif">
                                    Pengguna Aktif
                                </label>
                            </div>
                            <small class="text-muted">
                                Pengguna non-aktif tidak dapat login ke sistem.
                            </small>
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeModal">
                            <i class="bi bi-x-lg me-1"></i>Batal
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <span wire:loading.remove wire:target="save">
                                <i class="bi bi-save me-1"></i>
                                {{ $editId ? 'Perbarui' : 'Simpan' }}
                            </span>
                            <span wire:loading wire:target="save">
                                <span class="spinner-border spinner-border-sm me-1"></span>Menyimpan…
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

</div>
