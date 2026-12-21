<?php

namespace App\Livewire\Customer;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\WithFileUploads; // <-- WAJIB ADA INI
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use App\Models\User;

#[Layout('components.layouts.customer')]
#[Title('Pengaturan Akun')]
class CustomerSettings extends Component
{
    use WithFileUploads; // <-- WAJIB ADA INI

    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $address = '';
    public string $address_detail = '';

    public $avatar = null; // Untuk Livewire file upload
    public ?string $current_avatar = null; // Path avatar yang sedang aktif

    public string $email_password = '';
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    public array $original = [];

    private function normPhone(string $raw): string
    {
        $d = preg_replace('/\D+/', '', $raw) ?? '';
        if ($d === '') return '';
        if (str_starts_with($d, '0')) $d = '62' . substr($d, 1);
        elseif (str_starts_with($d, '8')) $d = '62' . $d;
        return $d;
    }

    public function mount()
    {
        $user = Auth::user();
        $internal = ['owner', 'super_admin', 'admin', 'cs', 'produksi', 'production'];

        if (in_array($user->role, $internal, true)) return redirect()->route('admin.dashboard');
        if ($user->role !== 'customer') abort(403, 'Akses ditolak.');

        $this->name           = (string) $user->name;
        $this->email          = (string) $user->email;
        $this->phone          = (string) ($user->phone ?? '');
        $this->address        = (string) ($user->address ?? '');
        $this->address_detail = (string) ($user->address_detail ?? '');
        $this->current_avatar = $user->avatar_url;
        $this->original       = $this->snapshot();
    }

    private function snapshot(): array
    {
        return [
            'name'           => $this->name,
            'email'          => $this->email,
            'phone'          => $this->phone,
            'address'        => $this->address,
            'address_detail' => $this->address_detail,
        ];
    }

    public function addLandmarkHint(string $hint): void
    {
        $hint = trim($hint);
        if ($hint === '') return;

        $current = trim($this->address_detail);
        if ($current !== '' && str_contains(mb_strtolower($current), mb_strtolower($hint))) {
            $this->dispatch('landmark-updated');
            return;
        }

        $this->address_detail = mb_substr($current === '' ? $hint : $current . ', ' . $hint, 0, 500);
        $this->dispatch('landmark-updated');
    }

    public function clearAddressDetail(): void
    {
        $this->address_detail = '';
        $this->dispatch('landmark-updated');
    }

    public function saveProfile(): void
    {
        $user = Auth::user();

        $data = $this->validate([
            'name'           => 'required|string|min:3|max:255',
            'email'          => 'required|email:rfc|max:255',
            'phone'          => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s().]+$/'],
            'address'        => 'nullable|string|max:1000',
            'address_detail' => 'nullable|string|max:500',
        ], [
            'name.required'      => 'Nama lengkap wajib diisi.',
            'name.min'           => 'Nama lengkap minimal 3 karakter.',
            'email.required'     => 'Alamat email wajib diisi.',
            'email.email'        => 'Format alamat email tidak valid.',
            'phone.regex'        => 'Nomor hanya boleh berisi angka, spasi, +, -, dan tanda kurung.',
            'phone.max'          => 'Nomor telepon terlalu panjang.',
            'address.max'        => 'Alamat lengkap maksimal 1000 karakter.',
            'address_detail.max' => 'Detail alamat / patokan maksimal 500 karakter.',
        ]);
        // UNIQUE PHONE (application-level, ramah)
        $pn = $this->normPhone((string) $this->phone);
        if ($pn !== '') {
            $dup = \Illuminate\Support\Facades\DB::table('users')
                ->whereRaw("regexp_replace(regexp_replace(coalesce(phone,''), '\\D', '', 'g'), '^(0)', '62') = ?", [$pn])
                ->where('id', '!=', auth()->id())->first();
            if ($dup) { $this->addError('phone', 'Nomor ini sudah terdaftar.'); return; }
        }


        $email = mb_strtolower(trim((string) $data['email']));
        $emailChanged = $email !== mb_strtolower((string) $user->email);

        // Unik tanpa memandang huruf besar-kecil
        if (User::whereRaw('LOWER(email) = ?', [$email])->where('id', '!=', $user->id)->exists()) {
            $this->addError('email', 'Email ini sudah digunakan akun lain.');
            return;
        }

        // Ubah email = perubahan sensitif: wajib konfirmasi sandi
        if ($emailChanged) {
            if (trim($this->email_password) === '') {
                $this->addError('email_password', 'Masukkan kata sandi Anda untuk mengubah email.');
                return;
            }
            if (!Hash::check($this->email_password, $user->password)) {
                $this->addError('email_password', 'Kata sandi salah.');
                return;
            }
        }

        $fill = [
            'name'           => trim((string) $data['name']),
            'email'          => $email,
            'phone'          => trim((string) ($data['phone'] ?? '')),
            'address'        => trim((string) ($data['address'] ?? '')),
            'address_detail' => trim((string) ($data['address_detail'] ?? '')),
        ];
        if ($emailChanged) $fill['email_verified_at'] = null;

        DB::transaction(function () use ($user, $fill) {
            $user->forceFill($fill)->save();
        });
        Auth::setUser($user);

        $this->name           = $fill['name'];
        $this->email          = $fill['email'];
        $this->phone          = $fill['phone'];
        $this->address        = $fill['address'];
        $this->address_detail = $fill['address_detail'];
        $this->email_password = '';
        $this->original       = $this->snapshot();

        if ($emailChanged) {
            if (method_exists($user, 'sendEmailVerificationNotification')) {
                try { $user->sendEmailVerificationNotification(); } catch (\Throwable $e) {}
            }
            session()->flash('success', 'Email diperbarui. Status verifikasi direset · silakan verifikasi email baru Anda.');
        } else {
            session()->flash('success', 'Perubahan profil berhasil disimpan.');
        }

        $this->dispatch('profile-saved');
    }

    public function resetProfile(): void
    {
        $this->name           = $this->original['name'];
        $this->email          = $this->original['email'];
        $this->phone          = $this->original['phone'];
        $this->address        = $this->original['address'];
        $this->address_detail = $this->original['address_detail'];

        $this->resetErrorBag(['name', 'email', 'phone', 'address', 'address_detail']);
        $this->dispatch('profile-reset');
    }
    
    public function saveAvatar(): void
    {
        $this->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'avatar.required' => 'Pilih file foto terlebih dahulu.',
            'avatar.image'    => 'File harus berupa gambar.',
            'avatar.mimes'    => 'Format yang diperbolehkan: JPG, PNG, JPEG, WEBP.',
            'avatar.max'      => 'Ukuran foto maksimal 2MB.',
        ]);

        $user = Auth::user();
        $old = (string) ($user->avatar ?? '');

        // Simpan BARU dulu; hapus lama hanya setelah berhasil
        $path = $this->avatar->store('avatars', 'public');
        if (!$path) {
            $this->addError('avatar', 'Gagal menyimpan foto. Coba lagi.');
            return;
        }

        $user->forceFill(['avatar' => $path])->save();
        Auth::setUser($user);

        if ($old !== '' && $old !== $path && Storage::disk('public')->exists($old)) {
            Storage::disk('public')->delete($old);
        }

        $this->current_avatar = $path;
        $this->avatar = null;

        session()->flash('success_avatar', 'Foto profil berhasil diperbarui.');
        $this->redirect(route('customer.settings'));
    }

    public function removeAvatar(): void
    {
        $user = Auth::user();

        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->forceFill(['avatar' => null])->save();
        Auth::setUser($user);

        $this->current_avatar = null;

        session()->flash('success_avatar', 'Foto profil dihapus.');
        $this->redirect(route('customer.settings'));
    }

    public function savePassword(): void
    {
        $user = Auth::user();

        $key = 'cust-pw:' . $user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('current_password', 'Terlalu banyak percobaan. Coba lagi dalam ' . RateLimiter::availableIn($key) . ' detik.');
            return;
        }

        $this->validate([
            'current_password' => 'required',
            'password'         => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.required' => 'Masukkan password Anda saat ini.',
            'password.required'         => 'Password baru wajib diisi.',
            'password.confirmed'        => 'Konfirmasi password tidak cocok.',
            'password.min'              => 'Password baru minimal 8 karakter.',
        ]);

        if (!Hash::check($this->current_password, $user->password)) {
            RateLimiter::hit($key, 120);
            $this->addError('current_password', 'Password saat ini salah.');
            return;
        }

        if (Hash::check($this->password, $user->password)) {
            $this->addError('password', 'Password baru harus berbeda dari password saat ini.');
            return;
        }

        RateLimiter::clear($key);

        DB::transaction(function () use ($user) {
            $user->forceFill(['password' => Hash::make($this->password)])->save();
        });
        Auth::setUser($user);

        $this->reset(['current_password', 'password', 'password_confirmation']);
        $this->resetErrorBag(['current_password', 'password', 'password_confirmation']);

        session()->flash('success_password', 'Password berhasil diperbarui.');
        $this->dispatch('password-saved');
    }

    public function render()
    {
        $this->current_avatar = Auth::user()->avatar;

        return view('livewire.customer.customer-settings', [
            'user'      => Auth::user(),
            'avatarUrl' => $this->avatarUrl(),
            'tierMeta'  => $this->tierMeta(),
        ]);
    }

    private function tierMeta(): array
    {
        return [
            'regular'  => ['label' => 'Regular',   'badge' => 'bg-ice-200 text-brand-800'],
            'silver'   => ['label' => 'Silver',    'badge' => 'bg-white/20 text-white'],
            'gold'     => ['label' => 'Gold',      'badge' => 'bg-amber-300 text-brand-950'],
            'vip'      => ['label' => 'VIP',       'badge' => 'bg-signal-400 text-brand-950'],
            'inactive' => ['label' => 'Non-Aktif', 'badge' => 'bg-red-500 text-white'],
        ];
    }

    private function avatarUrl(): ?string
    {
        $user = Auth::user();
        $path = (string) ($user->avatar ?? '');

        if ($path === '' || !Storage::disk('public')->exists($path)) {
            return null;
        }

        return route('media.avatar', ['user' => $user->id, 'v' => substr(md5($path), 0, 8)]);
    }
}