<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderMrpState extends Model
{
    protected $fillable = [
        'order_id', 'sync_status', 'payment_verified_at', 'last_change_type',
        'needs_reexplode', 'blocked_reason', 'last_synced_at',
    ];

    protected $casts = [
        'payment_verified_at' => 'datetime',
        'last_synced_at' => 'datetime',
        'needs_reexplode' => 'boolean',
    ];

    public function order() { return $this->belongsTo(Order::class); }
}