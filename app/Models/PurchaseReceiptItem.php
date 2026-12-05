<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseReceiptItem extends Model
{
    protected $fillable = [
        'purchase_receipt_id', 'purchase_request_id', 'material_id', 'material_batch_id',
        'quantity', 'quantity_received', 'quantity_accepted', 'quantity_rejected',
        'rejection_reason_code', 'rejection_reason', 'is_outside_pr',
        'unit', 'unit_cost', 'total_cost', 'batch_number', 'expiry_date',
    ];

    protected $casts = [
        'quantity'          => 'decimal:4',
        'quantity_received' => 'decimal:4',
        'quantity_accepted' => 'decimal:4',
        'quantity_rejected' => 'decimal:4',
        'unit_cost'         => 'decimal:2',
        'total_cost'        => 'decimal:2',
        'expiry_date'       => 'date',
        'is_outside_pr'     => 'boolean',
    ];

    /** Kode alasan penolakan preset (T-7). */
    public const REJECTION_REASONS = [
        'damaged'        => 'Rusak / cacat fisik',
        'wrong_spec'     => 'Spesifikasi tidak sesuai',
        'wrong_quantity' => 'Jumlah tidak sesuai',
        'expired'        => 'Kedaluwarsa saat tiba',
        'near_expiry'    => 'Umur simpan terlalu pendek',
        'wrong_material' => 'Bahan salah',
        'other'          => 'Sebab lain (wajib catatan)',
    ];

    public function receipt()        { return $this->belongsTo(PurchaseReceipt::class, 'purchase_receipt_id'); }
    public function purchaseRequest(){ return $this->belongsTo(PurchaseRequest::class, 'purchase_request_id'); }
    public function material()       { return $this->belongsTo(Material::class); }
    public function batch()          { return $this->belongsTo(MaterialBatch::class, 'material_batch_id'); }
}