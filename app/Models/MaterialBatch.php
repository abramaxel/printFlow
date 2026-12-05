<?php

namespace App\Models;

use App\Support\Decimal as D;
use Illuminate\Database\Eloquent\Model;

class MaterialBatch extends Model
{
    protected $fillable = [
        'material_id', 'batch_number', 'initial_quantity', 'remaining_quantity',
        'unit_cost', 'received_date', 'expiry_date', 'supplier', 'status',
        'blocked_reason', 'purchase_receipt_item_id',
    ];

    protected $casts = [
        'initial_quantity'   => 'decimal:4',
        'remaining_quantity' => 'decimal:4',
        'unit_cost'          => 'decimal:2',
        'received_date'      => 'date',
        'expiry_date'        => 'date',
    ];

    public const STATUS_ACTIVE   = 'active';
    public const STATUS_DEPLETED = 'depleted';
    public const STATUS_EXPIRED  = 'expired';
    public const STATUS_BLOCKED  = 'blocked';

    public function material()    { return $this->belongsTo(Material::class); }
    public function receiptItem() { return $this->belongsTo(PurchaseReceiptItem::class, 'purchase_receipt_item_id'); }

    /**
     * Layak pakai (I7): aktif, ada sisa, TIDAK kedaluwarsa, TIDAK terblokir.
     * Inilah satu-satunya scope yang boleh dipakai untuk pemotongan produksi.
     */
    public function scopeUsable($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->where('remaining_quantity', '>', 0)
            ->where(function ($w) {
                $w->whereNull('expiry_date')
                  ->orWhere('expiry_date', '>=', now()->toDateString());
            });
    }

    /** FIFO waktu nyata: expiry ASC (null terakhir), received ASC, id ASC. */
    public function scopeFifo($query)
    {
        return $query->orderByRaw('expiry_date IS NULL')   // false dulu → ada expiry didahulukan
                     ->orderBy('expiry_date')
                     ->orderBy('received_date')
                     ->orderBy('id');
    }

    /** Rencana FIFO indikatif untuk satu bahan (UC-11/UC-15). */
    public function scopeFifoFor($query, int $materialId)
    {
        return $query->where('material_id', $materialId)->usable()->fifo();
    }

    /** @deprecated Dahulu tidak menyaring expiry. Kini dialihkan ke usable(). */
    public function scopeAvailable($query)
    {
        return $query->usable();
    }

    /** Akan kedaluwarsa dalam jendela parameter — TIDAK termasuk yang sudah lewat. */
    public function scopeExpiringSoon($query, ?int $days = null)
    {
        $days = $days ?? SystemParameter::int('expiry_warning_days', 30);

        return $query->where('status', self::STATUS_ACTIVE)
            ->where('remaining_quantity', '>', 0)
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '>=', now()->toDateString())
            ->where('expiry_date', '<=', now()->addDays($days)->toDateString());
    }

    public function isExpired(): bool
    {
        return $this->expiry_date !== null
            && $this->expiry_date->toDateString() < now()->toDateString();
    }

    public function isUsable(): bool
    {
        return $this->status === self::STATUS_ACTIVE
            && D::isPos($this->remaining_quantity)
            && !$this->isExpired();
    }
}