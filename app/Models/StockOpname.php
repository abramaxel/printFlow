<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockOpname extends Model
{
    protected $table = 'stock_opnames';

    protected $fillable = [
        'opname_number', 'status', 'scope', 'category_id', 'notes',
        'counted_by', 'posted_by', 'posted_at',
        'items_count', 'variance_count', 'surplus_value', 'shrinkage_value',
    ];

    protected $casts = [
        'posted_at' => 'datetime',
        'items_count' => 'integer', 'variance_count' => 'integer',
        'surplus_value' => 'decimal:2', 'shrinkage_value' => 'decimal:2',
    ];

    public function items()   { return $this->hasMany(StockOpnameItem::class); }
    public function counter() { return $this->belongsTo(User::class, 'counted_by'); }
    public function poster()  { return $this->belongsTo(User::class, 'posted_by'); }

    public function isLocked(): bool { return $this->status !== 'draft'; }
}