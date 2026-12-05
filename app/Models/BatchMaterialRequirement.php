<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BatchMaterialRequirement extends Model
{
    protected $fillable = [
        'production_batch_id', 'material_id', 'basis_type', 'q_pesanan',
        'quantity_per_unit', 'scrap_percentage',
        'gross_before_rounding', 'gross_after_rounding',
        'reserved_quantity', 'issued_quantity', 'returned_quantity', 'shortage_quantity', 'unit',
    ];

    protected $casts = [
        'q_pesanan' => 'decimal:4', 'quantity_per_unit' => 'decimal:4',
        'scrap_percentage' => 'decimal:2',
        'gross_before_rounding' => 'decimal:4', 'gross_after_rounding' => 'decimal:4',
        'reserved_quantity' => 'decimal:4', 'issued_quantity' => 'decimal:4',
        'returned_quantity' => 'decimal:4', 'shortage_quantity' => 'decimal:4',
    ];

    public function productionBatch() { return $this->belongsTo(ProductionBatch::class); }
    public function material()        { return $this->belongsTo(Material::class); }
}