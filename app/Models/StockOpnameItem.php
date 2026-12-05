<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockOpnameItem extends Model
{
    protected $fillable = [
        'stock_opname_id', 'material_id', 'material_batch_id',
        'system_qty', 'reserved_qty', 'physical_qty', 'variance_qty',
        'expected_quantity', 'snapshot_at', 'counted_at',
        'unit_cost', 'variance_value', 'reason', 'notes',
    ];

    protected $casts = [
        'system_qty' => 'decimal:4', 'reserved_qty' => 'decimal:4',
        'physical_qty' => 'decimal:4', 'variance_qty' => 'decimal:4',
        'expected_quantity' => 'decimal:4', 'unit_cost' => 'decimal:2',
        'variance_value' => 'decimal:2',
        'snapshot_at' => 'datetime', 'counted_at' => 'datetime',
    ];

    public function opname()        { return $this->belongsTo(StockOpname::class, 'stock_opname_id'); }
    public function material()      { return $this->belongsTo(Material::class); }
    public function materialBatch() { return $this->belongsTo(MaterialBatch::class); }
}