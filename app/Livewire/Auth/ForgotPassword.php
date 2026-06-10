<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Lupa Password')]
class ForgotPassword extends Component
{
    /** @var string Email tujuan pengiriman tautan reset */
    #[Rule('required|email')]
    public string $email = '';

    /** @var bool Status apakah tautan sudah berhasil dikirim */
    public bool $sent = false;

    /**
     * Kirim tautan reset password ke email pengguna.
     */
    public function sendLink(): void
    {
        $this->validate();

        $status = Password::sendResetLink(['email' => $this->email]);

        if ($status === Password::RESET_LINK_SENT) {
            $this->sent = true;
        } else {
            // Tampilkan error jika email tidak ditemukan atau ada masalah pengiriman
            $this->addError('email', __($status));
        }
    }

    public function render()
    {
        return view('livewire.auth.forgot-password');
    }
}
