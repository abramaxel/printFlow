<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaterialMovement extends Model
{
    protected $fillable = [
        'material_id', 'material_batch_id', 'production_batch_id', 'user_id',
        'movement_type', 'sub_type', 'quantity', 'unit', 'unit_cost', 'total_cost',
        'balance_after', 'idempotency_key',
        'reference_type', 'reference_id', 'batch_number', 'expiry_date',
        'notes', 'movement_date',
    ];

    protected $casts = [
        'quantity'      => 'decimal:4',
        'balance_after' => 'decimal:4',
        'unit_cost'     => 'decimal:2',
        'total_cost'    => 'decimal:2',
        'movement_date' => 'datetime',
        'expiry_date'   => 'date',
    ];

    /** Sub-tipe pemakaian sah untuk d_rata (Bagian 6). */
    public const USAGE_SUBTYPES = ['production', 'rework', 'sample_print', 'machine_test'];

    public const TYPES = ['in', 'out', 'reserve', 'release', 'adjustment'];

    /** I9: append-only di lapisan model, sejajar trigger DB. */
    protected static function booted(): void
    {
        static::updating(function () {
            throw new \RuntimeException('I9: material_movements bersifat append-only, tidak dapat disunting.');
        });
        static::deleting(function () {
            throw new \RuntimeException('I9: material_movements bersifat append-only, tidak dapat dihapus.');
        });
    }

    public function material()        { return $this->belongsTo(Material::class); }
    public function batch()           { return $this->belongsTo(MaterialBatch::class, 'material_batch_id'); }
    public function productionBatch() { return $this->belongsTo(ProductionBatch::class, 'production_batch_id'); }
    public function user()            { return $this->belongsTo(User::class); }
    public function reference()       { return $this->morphTo(); }

    public function scopeIn($q)       { return $q->where('movement_type', 'in'); }
    public function scopeOut($q)      { return $q->where('movement_type', 'out'); }
    public function scopeReserve($q)  { return $q->where('movement_type', 'reserve'); }
    public function scopeRelease($q)  { return $q->where('movement_type', 'release'); }
    public function scopeAdjust($q)   { return $q->where('movement_type', 'adjustment'); }

    /** Hanya pemakaian nyata — retur/hapusbuku/opname dikecualikan. */
    public function scopeUsage($q)    { return $q->out()->whereIn('sub_type', self::USAGE_SUBTYPES); }
}