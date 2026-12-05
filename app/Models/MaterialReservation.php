<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaterialReservation extends Model
{
    protected $fillable = [
        'production_batch_id', 'material_id', 'material_batch_id',
        'reserved_quantity', 'status', 'reserved_at',
    ];

    protected $casts = [
        'reserved_quantity' => 'decimal:4',
        'reserved_at' => 'datetime',
    ];

    public const ACTIVE   = 'active';
    public const RELEASED = 'released';
    public const CONSUMED = 'consumed';

    public function productionBatch() { return $this->belongsTo(ProductionBatch::class); }
    public function material()        { return $this->belongsTo(Material::class); }
    public function materialBatch()   { return $this->belongsTo(MaterialBatch::class); }

    public function scopeActive($q) { return $q->where('status', self::ACTIVE); }
}