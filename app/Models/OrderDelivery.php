<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderDelivery extends Model
{
    protected $fillable = [
        'production_batch_id', 'order_id', 'delivered_quantity', 'delivery_method','delivery_code', 'qc_cycle_tag',
        'recipient_name', 'proof_file', 'recorded_by', 'delivered_at', 'notes', 'idempotency_key',
    ];

    protected $casts = [
        'delivered_quantity' => 'decimal:4',
        'delivered_at' => 'datetime',
    ];

    public function productionBatch() { return $this->belongsTo(ProductionBatch::class); }
    public function order()           { return $this->belongsTo(Order::class); }
    public function recorder()        { return $this->belongsTo(User::class, 'recorded_by'); }
}