<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QcInspection extends Model
{
    protected $fillable = [
        'production_batch_id', 'cycle_number', 'inspected_quantity',
        'passed_quantity', 'defect_quantity', 'evidence_file',
        'inspected_by', 'is_correction', 'corrects_id', 'notes',
    ];

    protected $casts = [
        'inspected_quantity' => 'decimal:4',
        'passed_quantity' => 'decimal:4',
        'defect_quantity' => 'decimal:4',
        'cycle_number' => 'integer',
        'is_correction' => 'boolean',
    ];

    public function productionBatch() { return $this->belongsTo(ProductionBatch::class); }
    public function inspector()       { return $this->belongsTo(User::class, 'inspected_by'); }
    public function corrects()        { return $this->belongsTo(self::class, 'corrects_id'); }

    /** UC-23: catatan append-only; koreksi lewat catatan baru bertipe koreksi. */
    protected static function booted(): void
    {
        static::updating(fn () => throw new \RuntimeException('Catatan QC bersifat append-only; buat catatan koreksi baru.'));
        static::deleting(fn () => throw new \RuntimeException('Catatan QC bersifat append-only.'));
    }
}