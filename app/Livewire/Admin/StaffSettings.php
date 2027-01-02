<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\User;

#[Layout('components.layouts.admin')]
#[Title('Profil & Akun')]
class StaffSettings extends Component
{
    use WithFileUploads;

    public string $name = '';
    public string $email = '';
    public string $phone = '';

    public $avatar = null;
    public ?string $currentAvatar = null;

    public string $email_password = '';
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    public array $original = [];
    public array $cols = [];

    public function mount(): void
    {
        $u = Auth::user();
        $role = (string) ($u->role ?? '');

        if (!$u || $role === 'customer') {
            abort(403, 'Halaman ini untuk akun staf internal.');
        }

        $this->cols = Schema::getColumnListing('users');

        $this->name = (string) $u->name;
        $this->email = (string) $u->email;
        $this->phone = (string) ($u->phone ?? '');
        $this->currentAvatar = $u->avatar ? (string) $u->avatar : null;

        $this->original = ['name' => $this->name, 'email' => $this->email, 'phone' => $this->phone];
    }

    private function avatarUrl(): ?string
    {
        $u = Auth::user();
        $path = (string) ($u->avatar ?? '');
        if ($path === '' || !Storage::disk('public')->exists($path)) return null;
        return route('media.avatar', ['user' => $u->id, 'v' => substr(md5($path), 0, 8)]);
    }

    public function saveProfile(): void
    {
        $u = Auth::user();

        $data = $this->validate([
            'name' => 'required|string|min:3|max:120',
            'email' => 'required|email:rfc|max:150',
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s().]+$/'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.min' => 'Nama minimal 3 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'phone.regex' => 'Nomor hanya boleh angka, spasi, +, -, dan tanda kurung.',
        ]);

        $email = mb_strtolower(trim((string) $data['email']));
        $emailChanged = $email !== mb_strtolower((string) $u->email);

        if (User::whereRaw('LOWER(email) = ?', [$email])->where('id', '!=', $u->id)->exists()) {
            $this->addError('email', 'Email sudah dipakai akun lain.');
            return;
        }

        if ($emailChanged) {
            if (trim($this->email_password) === '') {
                $this->addError('email_password', 'Masukkan kata sandi Anda untuk mengubah email.');
                return;
            }
            if (!Hash::check($this->email_password, $u->password)) {
                $this->addError('email_password', 'Kata sandi salah.');
                return;
            }
        }

        $fill = [
            'name' => trim((string) $data['name']),
            'email' => $email,
            'phone' => trim((string) ($data['phone'] ?? '')),
        ];
        if ($emailChanged && in_array('email_verified_at', $this->cols, true)) {
            $fill['email_verified_at'] = null;
        }

        DB::transaction(function () use ($u, $fill) {
            $u->forceFill($fill)->save();
        });
        Auth::setUser($u);

        $this->email = $email;
        $this->email_password = '';
        $this->original = ['name' => $u->name, 'email' => $u->email, 'phone' => (string) ($u->phone ?? '')];

        if ($emailChanged) {
            if (method_exists($u, 'sendEmailVerificationNotification')) {
                try { $u->sendEmailVerificationNotification(); } catch (\Throwable $e) {}
            }
            session()->flash('acc_success', 'Email diperbarui. Status verifikasi direset · silakan verifikasi email baru.');
        } else {
            session()->flash('acc_success', 'Profil diperbarui. Nama dan kontak Anda langsung berlaku di seluruh sistem.');
        }

        $this->redirect(route('admin.account'));
    }

    public function resetProfile(): void
    {
        foreach ($this->original as $k => $v) $this->{$k} = $v;
        $this->resetErrorBag(['name', 'email', 'phone']);
        $this->dispatch('acc-reset');
    }

    public function saveAvatar(): void
    {
        $this->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'avatar.required' => 'Pilih file foto terlebih dahulu.',
            'avatar.image' => 'File harus berupa gambar.',
            'avatar.mimes' => 'Format yang diperbolehkan: JPG, PNG, JPEG, WEBP.',
            'avatar.max' => 'Ukuran foto maksimal 2MB.',
        ]);

        $u = Auth::user();
        $old = (string) ($u->avatar ?? '');

        // Simpan baru dulu; hapus lama hanya setelah berhasil
        $path = $this->avatar->store('avatars', 'public');
        if (!$path) {
            $this->addError('avatar', 'Gagal menyimpan foto. Coba lagi.');
            return;
        }

        $u->forceFill(['avatar' => $path])->save();
        Auth::setUser($u);

        if ($old !== '' && $old !== $path && Storage::disk('public')->exists($old)) {
            Storage::disk('public')->delete($old);
        }

        $this->avatar = null;
        $this->currentAvatar = $path;

        session()->flash('acc_success', 'Foto profil diperbarui.');
        $this->redirect(route('admin.account'));
    }

    public function removeAvatar(): void
    {
        $u = Auth::user();

        if ($u->avatar && Storage::disk('public')->exists($u->avatar)) {
            Storage::disk('public')->delete($u->avatar);
        }

        $u->forceFill(['avatar' => null])->save();
        Auth::setUser($u);
        $this->currentAvatar = null;

        session()->flash('acc_success', 'Foto profil dihapus. Inisial nama dipakai kembali.');
        $this->redirect(route('admin.account'));
    }

    public function updatePassword(): void
    {
        $key = 'staff-pw:' . Auth::id();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('current_password', 'Terlalu banyak percobaan. Coba lagi dalam ' . RateLimiter::availableIn($key) . ' detik.');
            return;
        }

        $this->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.required' => 'Masukkan kata sandi saat ini.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'password.different' => 'Kata sandi baru harus berbeda dari yang lama.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        RateLimiter::clear($key);

        $u = Auth::user();
        DB::transaction(function () use ($u) {
            $u->forceFill(['password' => Hash::make($this->password)])->save();
        });
        Auth::setUser($u);

        $this->reset(['current_password', 'password', 'password_confirmation']);
        $this->resetErrorBag(['current_password', 'password']);

        session()->flash('acc_success', 'Kata sandi berhasil diganti. Gunakan kata sandi baru pada login berikutnya.');
        $this->dispatch('acc-password-done');
    }

    public function render()
    {
        // P1: deteksi replay snapshot. Checksum tidak terikat user, jadi snapshot
        // orang lain bisa dipakai. 'original' diisi saat mount dari pemilik snapshot
        // dan tidak bisa dipalsukan (checksum). Bila beda dari user aktif -> buang.
        $live = Auth::user();
        $snapEmail = mb_strtolower((string) ($this->original['email'] ?? ''));
        if ($live && $snapEmail !== mb_strtolower((string) $live->email)) {
            $this->name  = (string) $live->name;
            $this->email = (string) $live->email;
            $this->phone = (string) ($live->phone ?? '');
            $this->currentAvatar = $live->avatar ? (string) $live->avatar : null;
            $this->original = ['name' => $this->name, 'email' => $this->email, 'phone' => $this->phone];
        }

        $u = Auth::user();
        $role = (string) ($u->role ?? '');

        $roleLabel = match ($role) {
            'owner' => 'Owner',
            'super_admin' => 'Super Admin',
            'admin' => 'Admin',
            'cs' => 'Customer Service',
            'produksi', 'production' => 'Produksi / Gudang',
            default => ucfirst(str_replace('_', ' ', $role)),
        };

        $access = match (true) {
            in_array($role, ['owner', 'super_admin'], true) => [
                'Seluruh modul & master data',
                'Persetujuan purchase request',
                'Revisi deadline & eskalasi produksi',
                'CRM, dashboard inventory, audit trail',
                'Pengaturan toko & rekening pembayaran',
            ],
            $role === 'admin' => [
                'Pesanan, invoice, verifikasi pembayaran',
                'Master data & pengaturan terbatas',
                'Penerimaan barang & audit trail',
                'CRM pelanggan',
            ],
            $role === 'cs' => [
                'Buat pesanan & terbitkan invoice',
                'Follow-up pembayaran pelanggan',
                'Komunikasi serah terima & kendala',
            ],
            default => [
                'Antrian produksi & BOM layanan',
                'Ajukan purchase request',
                'Penerimaan barang & stock opname',
                'Audit trail persediaan',
            ],
        };

        $verified = in_array('email_verified_at', $this->cols, true)
            ? ($u->email_verified_at ? Carbon::parse($u->email_verified_at)->format('d M Y') : null)
            : 'n/a';

        return view('livewire.admin.staff-settings', [
            'user' => $u,
            'avatarUrl' => $this->avatarUrl(),
            'roleLabel' => $roleLabel,
            'access' => $access,
            'joined' => $u->created_at ? Carbon::parse($u->created_at)->format('d M Y') : '·',
            'updated' => $u->updated_at ? Carbon::parse($u->updated_at)->format('d M Y, H:i') : '·',
            'verified' => $verified,
            'statusLabel' => (string) ($u->status ?? 'active'),
        ]);
    }
}