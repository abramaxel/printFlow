<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NonProductionIssue extends Model
{
    protected $fillable = [
        'issue_type', 'material_id', 'material_batch_id', 'quantity', 'unit',
        'unit_cost', 'total_cost', 'reason', 'reference_type', 'reference_id',
        'evidence_file', 'issued_by', 'idempotency_key', 'issued_at',
    ];

    protected $casts = [
        'quantity' => 'decimal:4', 'unit_cost' => 'decimal:2', 'total_cost' => 'decimal:2',
        'issued_at' => 'datetime',
    ];

    public const TYPES = [
        'return_to_supplier' => 'Retur ke pemasok',
        'sample_print'       => 'Contoh cetak',
        'machine_test'       => 'Uji mesin',
        'damage_writeoff'    => 'Kerusakan',
        'expired_writeoff'   => 'Penghapusbukuan kedaluwarsa',
    ];

    public function material()      { return $this->belongsTo(Material::class); }
    public function materialBatch() { return $this->belongsTo(MaterialBatch::class); }
    public function issuer()        { return $this->belongsTo(User::class, 'issued_by'); }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \RuntimeException('Jejak pengeluaran non-produksi bersifat append-only.'));
        static::deleting(fn () => throw new \RuntimeException('Jejak pengeluaran non-produksi bersifat append-only.'));
    }
}