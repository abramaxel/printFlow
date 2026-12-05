<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * T-9: HANYA cache tampilan (aturan S1).
 * DILARANG dipakai untuk memutuskan reservasi, memotong batch,
 * menentukan batas sah pengambilan, atau mengesahkan opname.
 * Semua transaksi stok wajib membaca baris hidup dengan lockForUpdate.
 */
class MaterialStatusSnapshot extends Model
{
    protected $fillable = [
        'material_id', 'computed_at', 's', 'b', 'u', 'r', 'n',
        'rop_star', 'status', 'urgency', 'valuation', 'qualifiers_json',
    ];

    protected $casts = [
        'computed_at' => 'datetime',
        's' => 'decimal:4', 'b' => 'decimal:4', 'u' => 'decimal:4',
        'r' => 'decimal:4', 'n' => 'decimal:4', 'rop_star' => 'decimal:4',
        'valuation' => 'decimal:2',
        'qualifiers_json' => 'array',
    ];

    public function material() { return $this->belongsTo(Material::class); }

    /** Penanda waktu untuk UI: cuplikan lebih tua dari 1 jam dianggap basi. */
    public function isStale(int $minutes = 60): bool
    {
        return $this->computed_at === null || $this->computed_at->lt(now()->subMinutes($minutes));
    }
}