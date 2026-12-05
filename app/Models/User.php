<?php

namespace App\Models;

use App\Models\SystemParameter;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    /** Taksonomi peran tunggal — selaras dengan middleware (T5-03). */
    public const ROLE_CUSTOMER    = 'customer';
    public const ROLE_ADMIN       = 'admin';
    public const ROLE_CS          = 'cs';
    public const ROLE_PRODUKSI    = 'produksi';
    public const ROLE_PRODUCTION  = 'production';
    public const ROLE_OWNER       = 'owner';
    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const INTERNAL_ROLES = [
        self::ROLE_OWNER, self::ROLE_SUPER_ADMIN, self::ROLE_ADMIN,
        self::ROLE_CS, self::ROLE_PRODUKSI, self::ROLE_PRODUCTION,
    ];

    public const OWNER_ROLES = [self::ROLE_OWNER, self::ROLE_SUPER_ADMIN];

    /** 'role' SENGAJA tidak fillable — cegah eskalasi hak via mass-assignment (T2-22). */
    protected $fillable = [
        'name', 'email', 'password', 'phone', 'address', 'address_detail',
        'company_name', 'customer_type', 'is_guest', 'tier', 'internal_notes',
        'status', 'avatar', 'must_change_password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at'    => 'datetime',
            'last_login_at'        => 'datetime',
            'frozen_at'            => 'datetime',
            'password'             => 'hashed',
            'is_guest'             => 'boolean',
            'needs_reverification' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    /** Email selalu huruf kecil (T2-23). */
    protected function email(): Attribute
    {
        return Attribute::make(
            get: fn (?string $v) => $v,
            set: fn (?string $v) => $v === null ? null : mb_strtolower(trim($v)),
        );
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::get(function (?string $value) {
            if (!$value) return null;
            if (str_starts_with($value, 'http')) return $value;
            return Storage::disk('public')->exists($value) ? Storage::url($value) : null;
        });
    }

    /** Penetapan peran hanya lewat jalur terkontrol (registrasi server / admin luring). */
    public function assignRole(string $role): void
    {
        $allowed = array_merge(self::INTERNAL_ROLES, [self::ROLE_CUSTOMER]);
        if (!in_array($role, $allowed, true)) {
            throw new \InvalidArgumentException("Peran tidak dikenal: {$role}");
        }
        $this->forceFill(['role' => $role])->save();
    }

    // === CEK PERAN & STATUS ===
    public function isOwner(): bool      { return in_array($this->role, self::OWNER_ROLES, true); }
    public function isSuperAdmin(): bool { return $this->isOwner(); }
    public function isAdmin(): bool      { return in_array($this->role, [self::ROLE_ADMIN, ...self::OWNER_ROLES], true); }
    public function isCustomer(): bool   { return $this->role === self::ROLE_CUSTOMER; }
    public function isProduction(): bool { return in_array($this->role, [self::ROLE_PRODUKSI, self::ROLE_PRODUCTION, ...self::OWNER_ROLES], true); }
    public function isInternal(): bool   { return in_array($this->role, self::INTERNAL_ROLES, true); }
    public function isActive(): bool     { return $this->status === 'active'; }

    /** UC-21: dormansi hanya untuk pelanggan, memakai parameter sistem. */
    public function isDormant(): bool
    {
        if (!$this->isCustomer()) return false;
        $days = SystemParameter::int('customer_dormancy_days', 90);
        $last = $this->last_login_at ?? $this->created_at;
        return $last !== null && $last->lt(now()->subDays($days));
    }

    /** UC-01: belum verifikasi ATAU dorman tidak boleh mendapat sesi. */
        /** UC-01: belum verifikasi, dorman, atau dibekukan tidak boleh mendapat sesi. */
    public function mayStartSession(): bool
    {
        if (!$this->isActive()) return false;
        if ($this->frozen_at !== null) return false;
        if ($this->isCustomer()) {
            if ($this->email_verified_at === null) return false;
            if ($this->isDormant() || $this->needs_reverification) return false;
        }
        return true;
    }

    // === STATUS AUTENTIKASI: hanya lewat method terkontrol, bukan mass-assignment ===

    /** UC-03: verifikasi email selesai. Tidak membentuk sesi. */
    public function markEmailVerified(): void
    {
        $this->forceFill([
            'email_verified_at'    => now(),
            'needs_reverification' => false,
        ])->save();
    }

    /** UC-01: catat waktu masuk (dipakai setelah sesi sah dibuat). */
    public function recordLogin(): void
    {
        $this->forceFill(['last_login_at' => now()])->save();
    }

    /** UC-21: paksa verifikasi ulang tanpa menghapus email_verified_at asli. */
    public function flagForReverification(): void
    {
        $this->forceFill(['needs_reverification' => true])->save();
    }

    public function freeze(): void
    {
        $this->forceFill(['frozen_at' => now()])->save();
    }

    public function unfreeze(): void
    {
        $this->forceFill(['frozen_at' => null])->save();
    }

    public function orders()   { return $this->hasMany(Order::class); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function emailHistories() { return $this->hasMany(UserEmailHistory::class); }
}