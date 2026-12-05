<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BatchMaterialIssue extends Model
{
    protected $fillable = [
        'production_batch_id', 'material_id', 'material_batch_id', 'requirement_id',
        'quantity', 'unit_cost', 'total_cost', 'issue_type', 'rework_cycle',
        'deviation_from_fifo', 'deviation_reason', 'idempotency_key', 'issued_by', 'issued_at',
    ];

    protected $casts = [
        'quantity' => 'decimal:4', 'unit_cost' => 'decimal:2', 'total_cost' => 'decimal:2',
        'rework_cycle' => 'integer', 'deviation_from_fifo' => 'boolean',
        'issued_at' => 'datetime',
    ];

    public function productionBatch() { return $this->belongsTo(ProductionBatch::class); }
    public function material()        { return $this->belongsTo(Material::class); }
    public function materialBatch()   { return $this->belongsTo(MaterialBatch::class); }
    public function requirement()     { return $this->belongsTo(BatchMaterialRequirement::class, 'requirement_id'); }
    public function issuer()          { return $this->belongsTo(User::class, 'issued_by'); }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \RuntimeException('Jejak pengeluaran bahan bersifat append-only.'));
        static::deleting(fn () => throw new \RuntimeException('Jejak pengeluaran bahan bersifat append-only.'));
    }
}