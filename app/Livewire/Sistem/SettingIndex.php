<?php

namespace App\Livewire\Sistem;

use App\Models\Setting;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Komponen Livewire: Pengaturan Sistem.
 *
 * Menampilkan seluruh parameter sistem yang dikelompokkan per grup,
 * dengan kemampuan edit inline per baris untuk pengguna yang berhak.
 */
#[Layout('layouts.app')]
#[Title('Pengaturan Sistem')]
class SettingIndex extends Component
{
    /**
     * Koleksi settings dikelompokkan per grup.
     *
     * @var \Illuminate\Support\Collection
     */
    public $settings;

    /**
     * Key setting yang sedang diedit (kosong jika tidak ada).
     */
    public string $editKey = '';

    /**
     * Nilai sementara untuk field yang sedang diedit.
     */
    public string $editValue = '';

    /**
     * Keterangan / deskripsi setting yang sedang diedit.
     */
    public string $editLabel = '';

    /**
     * Muat semua settings dari database dan kelompokkan per grup.
     */
    public function mount(): void
    {
        $this->loadSettings();
    }

    /**
     * Mulai mode edit untuk setting tertentu berdasarkan key.
     */
    public function startEdit(string $key): void
    {
        $setting = Setting::where('key', $key)->first();

        if (! $setting) {
            return;
        }

        $this->editKey   = $setting->key;
        $this->editValue = (string) ($setting->value ?? '');
        $this->editLabel = $setting->keterangan ?? $setting->key;
    }

    /**
     * Simpan perubahan nilai setting ke database.
     */
    public function save(): void
    {
        $this->validate([
            'editValue' => ['present'],
        ]);

        $setting = Setting::where('key', $this->editKey)->firstOrFail();
        $setting->update(['value' => $this->editValue]);

        session()->flash('success', "Setting [{$this->editKey}] berhasil diperbarui.");

        $this->cancelEdit();
        $this->loadSettings();
    }

    /**
     * Batalkan mode edit dan reset state.
     */
    public function cancelEdit(): void
    {
        $this->editKey   = '';
        $this->editValue = '';
        $this->editLabel = '';
    }

    /**
     * Render komponen dengan data settings terkelompok.
     */
    public function render(): \Illuminate\View\View
    {
        return view('livewire.sistem.setting-index', [
            'settings' => $this->settings,
        ]);
    }

    // ──────────────────────────────────────────────────────
    // Private helpers
    // ──────────────────────────────────────────────────────

    /**
     * Ambil semua settings dari database dan kelompokkan per grup.
     */
    private function loadSettings(): void
    {
        $this->settings = Setting::orderBy('grup')->orderBy('key')->get()->groupBy('grup');
    }
}
