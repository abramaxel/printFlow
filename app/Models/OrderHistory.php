<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id', 'user_id', 'actor_role', 'action',
        'old_status', 'new_status', 'warning_code', 'context_json', 'notes',
    ];

    protected $casts = ['context_json' => 'array'];

    public function order() { return $this->belongsTo(Order::class); }
    public function user()  { return $this->belongsTo(User::class); }
}