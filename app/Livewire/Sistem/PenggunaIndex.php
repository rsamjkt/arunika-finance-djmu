<?php

namespace App\Livewire\Sistem;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Manajemen Pengguna')]
class PenggunaIndex extends Component
{
    use WithPagination;

    // ── Koleksi & filter ────────────────────────────────────────────────────
    public $users;
    public string $search = '';

    // ── State modal ─────────────────────────────────────────────────────────
    public bool $showModal  = false;
    public ?int $editId     = null;

    // ── Field form ──────────────────────────────────────────────────────────
    public string $nama     = '';
    public string $email    = '';
    public string $password = '';
    public string $role     = '';
    public bool   $aktif    = true;

    // ── Data pendukung ──────────────────────────────────────────────────────
    public $roles = [];

    // ────────────────────────────────────────────────────────────────────────

    public function mount(): void
    {
        $this->roles = \Spatie\Permission\Models\Role::pluck('name')->toArray();
        // $this->users tidak perlu di-assign di sini; render() memanggil getUsers()
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * Query pengguna dengan pagination (dipanggil dari render).
     */
    public function getUsers()
    {
        return User::with('roles')
            ->when(
                $this->search,
                fn ($q, $s) => $q->where('name', 'like', "%{$s}%")
                                  ->orWhere('email', 'like', "%{$s}%")
            )
            ->orderBy('name')
            ->paginate(15);
    }

    // ── Buka modal ──────────────────────────────────────────────────────────

    public function openCreate(): void
    {
        $this->resetForm();
        $this->editId    = null;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $user = User::with('roles')->findOrFail($id);

        $this->editId   = $user->id;
        $this->nama     = $user->name;
        $this->email    = $user->email;
        $this->password = '';   // kosongkan; isi jika ingin ubah
        $this->role     = $user->roles->first()?->name ?? '';
        // Aktif: gunakan email_verified_at sebagai penanda aktif/non-aktif
        $this->aktif    = ! is_null($user->email_verified_at);

        $this->showModal = true;
    }

    // ── Simpan (create / update) ─────────────────────────────────────────────

    public function save(): void
    {
        $rules = [
            'nama'  => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                \Illuminate\Validation\Rule::unique('users', 'email')->ignore($this->editId),
            ],
            'role'     => ['required', \Illuminate\Validation\Rule::in($this->roles)],
        ];

        // Password wajib saat create, opsional saat edit
        if ($this->editId === null) {
            $rules['password'] = 'required|min:8';
        } else {
            $rules['password'] = 'nullable|min:8';
        }

        $this->validate($rules, [
            'nama.required'     => 'Nama pengguna wajib diisi.',
            'email.required'    => 'Alamat email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'email.unique'      => 'Email sudah digunakan oleh pengguna lain.',
            'password.required' => 'Password wajib diisi untuk pengguna baru.',
            'password.min'      => 'Password minimal 8 karakter.',
            'role.required'     => 'Role pengguna wajib dipilih.',
            'role.in'           => 'Role yang dipilih tidak tersedia.',
        ]);

        if ($this->editId) {
            // ── Update ────────────────────────────────────────────────────
            $user = User::findOrFail($this->editId);
            $data = ['name' => $this->nama, 'email' => $this->email];

            if (! empty($this->password)) {
                $data['password'] = Hash::make($this->password);
            }

            // Kelola status aktif via email_verified_at
            $data['email_verified_at'] = $this->aktif
                ? ($user->email_verified_at ?? now())
                : null;

            $user->update($data);
            $user->syncRoles([$this->role]);

            session()->flash('success', "Pengguna '{$user->name}' berhasil diperbarui.");
        } else {
            // ── Create ────────────────────────────────────────────────────
            $user = User::create([
                'name'               => $this->nama,
                'email'              => $this->email,
                'password'           => Hash::make($this->password),
                'email_verified_at'  => $this->aktif ? now() : null,
            ]);
            $user->assignRole($this->role);

            session()->flash('success', "Pengguna '{$user->name}' berhasil ditambahkan.");
        }

        $this->showModal = false;
        $this->resetForm();
    }

    // ── Toggle aktif (email_verified_at) ─────────────────────────────────────

    public function toggleAktif(int $id): void
    {
        $user = User::findOrFail($id);

        // Jangan izinkan menonaktifkan diri sendiri
        if ($user->id === auth()->id()) {
            session()->flash('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
            return;
        }

        if (is_null($user->email_verified_at)) {
            $user->update(['email_verified_at' => now()]);
            session()->flash('success', "Pengguna '{$user->name}' diaktifkan.");
        } else {
            $user->update(['email_verified_at' => null]);
            session()->flash('warning', "Pengguna '{$user->name}' dinonaktifkan.");
        }
    }

    // ── Reset password sementara ──────────────────────────────────────────────

    public function resetPassword(int $id): void
    {
        $user = User::findOrFail($id);
        $tempPassword = 'Password@123';

        $user->update(['password' => Hash::make($tempPassword)]);

        session()->flash('warning',
            "Password '{$user->name}' direset ke: {$tempPassword} — Minta pengguna segera mengganti password.");
    }

    // ── Hapus pengguna ────────────────────────────────────────────────────────

    public function deleteUser(int $id): void
    {
        if ($id === auth()->id()) {
            session()->flash('error', 'Anda tidak dapat menghapus akun sendiri.');
            return;
        }

        $user = User::findOrFail($id);
        $nama = $user->name;

        // Cabut semua role sebelum hapus
        $user->syncRoles([]);
        $user->delete();

        session()->flash('success', "Pengguna '{$nama}' berhasil dihapus.");
    }

    // ── Tutup modal ───────────────────────────────────────────────────────────

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function resetForm(): void
    {
        $this->nama     = '';
        $this->email    = '';
        $this->password = '';
        $this->role     = '';
        $this->aktif    = true;
        $this->resetValidation();
    }

    // ── Render ────────────────────────────────────────────────────────────────

    public function render()
    {
        return view('livewire.sistem.pengguna-index', [
            'users' => $this->getUsers(),
            'roles' => $this->roles,
        ]);
    }
}
