<?php

namespace App\Livewire\Auth;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Illuminate\Support\Facades\RateLimiter;

#[Layout('components.layouts.auth')]
#[Title('Verifikasi Email')]
class VerifyEmail extends Component
{
    public string $notice = '';
    public string $failure = '';

    private function home(): string
    {
        $role = (string) (auth()->user()?->role ?? 'customer');
        if ($role === 'customer' && \Illuminate\Support\Facades\Route::has('customer.dashboard')) {
            return route('customer.dashboard');
        }
        if (\Illuminate\Support\Facades\Route::has('admin.dashboard')) return route('admin.dashboard');
        return url('/');
    }

    public function resend()
    {
        $this->notice = '';
        $this->failure = '';

        $user = auth()->user();
        if (!$user) return redirect()->route('login');

        if (method_exists($user, 'hasVerifiedEmail') && $user->hasVerifiedEmail()) {
            return redirect($this->home());
        }

        $key = 'verify-resend:' . $user->id;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->failure = 'Tunggu ' . RateLimiter::availableIn($key) . ' detik sebelum meminta ulang.';
            return;
        }
        RateLimiter::hit($key, 60);

        if (!method_exists($user, 'sendEmailVerificationNotification')) {
            $this->failure = 'Akun ini tidak menggunakan verifikasi email. Hubungi admin.';
            return;
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            $this->failure = 'Gagal mengirim email. Coba lagi beberapa saat.';
            return;
        }

        $this->notice = 'Tautan verifikasi telah dikirim ulang ke email Anda.';
        session()->flash('success', $this->notice);
    }

    public function render()
    {
        return view('livewire.auth.verify-email');
    }
}