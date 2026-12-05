<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductionBatch extends Model
{
    protected $fillable = [
        'batch_number', 'order_item_id', 'service_bom_id', 'bom_version', 'quantity',
        'status', 'readiness_status', 'priority', 'needed_by_date',
        'qc_passed_quantity', 'qc_defect_pending', 'rework_cycle', 'actual_material_cost',
        'started_at', 'finished_at',
    ];

    protected $casts = [
        'quantity' => 'decimal:4', 'qc_passed_quantity' => 'decimal:4',
        'qc_defect_pending' => 'decimal:4', 'actual_material_cost' => 'decimal:2',
        'bom_version' => 'integer', 'rework_cycle' => 'integer',
        'needed_by_date' => 'date', 'started_at' => 'datetime', 'finished_at' => 'datetime',
    ];

    public const READINESS_READY   = 'siap_produksi';
    public const READINESS_WAITING = 'menunggu_bahan';

    public function orderItem()    { return $this->belongsTo(OrderItem::class); }
    public function bom()          { return $this->belongsTo(ServiceBom::class, 'service_bom_id'); }
    public function requirements() { return $this->hasMany(BatchMaterialRequirement::class); }
    public function reservations() { return $this->hasMany(MaterialReservation::class); }
    public function issues()       { return $this->hasMany(BatchMaterialIssue::class); }
    public function inspections()  { return $this->hasMany(QcInspection::class); }
    public function deliveries()   { return $this->hasMany(OrderDelivery::class); }
    public function statusHistory(){ return $this->hasMany(ProductionStatusHistory::class); }

    public function scopeWaiting($q) { return $q->where('readiness_status', self::READINESS_WAITING); }
    public function scopeReady($q)   { return $q->where('readiness_status', self::READINESS_READY); }
}