<?php

namespace App\Models;

use App\Support\Decimal as D;
use Illuminate\Database\Eloquent\Model;

class ServiceBomItem extends Model
{
    protected $fillable = [
        'service_bom_id', 'material_id', 'quantity_per_unit',
        'unit', 'basis_type', 'scrap_percentage', 'is_primary', 'sort_order', 'notes',
    ];

    protected $casts = [
        'quantity_per_unit' => 'decimal:4',
        'scrap_percentage'  => 'decimal:2',
        'is_primary'        => 'boolean',
        'sort_order'        => 'integer',
    ];

    public const BASIS_AREA = 'area';
    public const BASIS_UNIT = 'unit';

    public function bom()      { return $this->belongsTo(ServiceBom::class, 'service_bom_id'); }
    public function material() { return $this->belongsTo(Material::class); }

    /**
     * Persamaan 2.1 — kebutuhan kotor SATU komponen untuk SATU baris batch.
     *
     *   Q basis luas = panjang × lebar × kuantitas (METER → m²)
     *   Q basis unit = kuantitas
     *   kebutuhan    = quantity_per_unit × (1 + scrap/100) × Q
     *
     * Pembulatan: pcs → KE ATAS ke bilangan bulat; m2/liter → tetap 4 desimal.
     * Nilai SEBELUM dan SESUDAH pembulatan dikembalikan dua-duanya.
     *
     * @param string|int|float $areaM2   luas total baris batch (m²)
     * @param string|int       $quantity kuantitas permintaan baris batch
     */
    public function calculateRequirement(string|int|float $areaM2, string|int $quantity): array
    {
        $basis = $this->basis_type === self::BASIS_UNIT ? self::BASIS_UNIT : self::BASIS_AREA;
        $q     = $basis === self::BASIS_UNIT ? D::of($quantity) : D::of($areaM2);

        $scrapFactor = D::add(1, D::div($this->scrap_percentage, 100));
        $gross       = D::mul(D::mul($this->quantity_per_unit, $scrapFactor), $q);

        $unit    = strtolower(trim((string) $this->unit));
        $isPcs   = $unit === 'pcs';
        $rounded = $isPcs ? D::ceilToInt($gross) : $gross;

        return [
            'basis_type'            => $basis,
            'q_pesanan'             => D::fmt($q),
            'gross_before_rounding' => $gross,
            'gross_after_rounding'  => $rounded,
            'unit'                  => $unit,
            'rounding_applied'      => $isPcs && D::cmp($gross, $rounded) !== 0,
        ];
    }

    /**
     * @deprecated Shim transisi agar MrpEngine lama tidak fatal.
     * Hanya benar untuk basis AREA. Kelompok C WAJIB mengganti semua
     * pemanggilan ke calculateRequirement($areaM2, $quantity).
     */
    public function calculateNeed(string|int|float $outputQuantity): string
    {
        return $this->calculateRequirement($outputQuantity, 1)['gross_after_rounding'];
    }
}