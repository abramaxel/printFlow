<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PasswordResetOtp extends Model
{
    protected $table = 'password_reset_otps';

    protected $fillable = [
        'user_id', 'identifier', 'channel', 'destination',
        'otp_hash', 'attempts', 'expires_at', 'verified_at',
        'consumed_at', 'reset_token', 'ip',
    ];

    protected $casts = [
        'attempts' => 'integer',
        'expires_at' => 'datetime',
        'verified_at' => 'datetime',
        'consumed_at' => 'datetime',
    ];

    protected $hidden = ['otp_hash', 'reset_token'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isConsumed(): bool
    {
        return $this->consumed_at !== null;
    }

    public function isUsable(): bool
    {
        if ($this->isConsumed() || $this->isExpired()) return false;
        return $this->attempts < (int) config('otp.max_attempts', 5);
    }

    public function scopeUsable($q)
    {
        return $q->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->where('attempts', '<', (int) config('otp.max_attempts', 5));
    }
}