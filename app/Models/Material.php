<?php

namespace App\Models;

use App\Support\Decimal as D;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Material extends Model
{
    /** Selaras dengan skema hasil Kelompok A · kolom hantu price/threshold dihapus (T2-07). */
    /** Cache B per permintaan. Hanya diisi oleh render (baca-saja). */
    protected static bool $stockCacheOn = false;
    protected static array $bCache = [];

    protected $fillable = [
        'name', 'code', 'slug', 'category_id', 'unit', 'description',
        'price_per_m2', 'purchase_price',
        'stock', 'stock_reserved', 'safety_stock', 'minimum_stock', 'maximum_stock',
        'lead_time_days', 'minimum_order_quantity', 'order_multiple',
        'sheet_length', 'sheet_width',
        'is_batch_tracked', 'shelf_life_days', 'is_active',
    ];

    protected $casts = [
        'stock' => 'decimal:4', 'stock_reserved' => 'decimal:4',
        'safety_stock' => 'decimal:4', 'minimum_stock' => 'decimal:4', 'maximum_stock' => 'decimal:4',
        'minimum_order_quantity' => 'decimal:4', 'order_multiple' => 'decimal:4',
        'sheet_length' => 'decimal:4', 'sheet_width' => 'decimal:4',
        'price_per_m2' => 'decimal:2', 'purchase_price' => 'decimal:2',
        'lead_time_days' => 'integer', 'shelf_life_days' => 'integer',
        'is_batch_tracked' => 'boolean', 'is_active' => 'boolean',
        'opname_locked_at' => 'datetime',
    ];

    /** Sub-tipe pemakaian yang SAH untuk d_rata (Bagian 6). */
    public const USAGE_SUBTYPES = ['production', 'rework', 'sample_print', 'machine_test'];

    // === RELASI ===
    public function category()         { return $this->belongsTo(Category::class); }
    public function orderItems()       { return $this->hasMany(OrderItem::class); }
    public function movements()        { return $this->hasMany(MaterialMovement::class); }
    public function batches()          { return $this->hasMany(MaterialBatch::class); }
    public function purchaseRequests() { return $this->hasMany(PurchaseRequest::class); }
    public function serviceBomItems()  { return $this->hasMany(ServiceBomItem::class); }
    public function requirements()     { return $this->hasMany(BatchMaterialRequirement::class); }

    // === VARIABEL STOK: S, B, U, R, N (Bagian 6) ===

    /** S · stok fisik tercatat. */
    public function getSAttribute(): string
    {
        return D::of($this->stock);
    }

    /** B · akumulasi sisa batch kedaluwarsa; 0 bila tidak dilacak batch. */
    public function getBAttribute(): string
    {
        if (!$this->is_batch_tracked) return D::of(0);
        $id = (int) $this->id;
        if (self::$stockCacheOn && array_key_exists($id, self::$bCache)) return self::$bCache[$id];

        $sum = DB::table('material_batches')
            ->where('material_id', $this->id)
            ->where(function ($q) {
                $q->where('status', 'expired')
                  ->orWhere(function ($w) {
                      $w->whereNotNull('expiry_date')->where('expiry_date', '<', now()->toDateString());
                  });
            })
            ->sum('remaining_quantity');

        return self::$bCache[$id] = D::of($sum);
    }

    /** U = S − B · stok layak pakai. */
    public function getUAttribute(): string
    {
        return D::max(0, D::sub($this->s, $this->b));
    }

    /** R · stok teralokasi. */
    public function getRAttribute(): string
    {
        return D::of($this->stock_reserved);
    }

    /** N = U − R · stok bebas layak pakai. Inilah batas reservasi (UC-11). */
    public function getNAttribute(): string
    {
        return D::sub($this->u, $this->r);
    }

    /** Kompatibilitas: accessor lama kini mengembalikan N yang benar (bukan S − R). */
    public function getAvailableStockAttribute(): string
    {
        return $this->n;
    }

    // === d_rata & ROP* ===

    /** d_rata HANYA dari 4 sub-tipe pemakaian; jendela dari parameter sistem. */
    public function getAverageDailyUsage(?int $days = null): string
    {
        $days = $days ?? SystemParameter::int('usage_observation_days', 30);
        if ($days < 1) return D::of(0);

        $total = MaterialMovement::where('material_id', $this->id)
            ->where('movement_type', 'out')
            ->whereIn('sub_type', self::USAGE_SUBTYPES)
            ->where('movement_date', '>=', now()->subDays($days)->startOfDay())
            ->sum('quantity');

        return D::div($total, $days);
    }

    /** ROP* = max(d_rata × L + SS, minimum_stock). L dalam HARI KALENDER. */
    public function calculateRop(): string
    {
        $lead = (int) ($this->lead_time_days ?? 0);
        $demandDuringLead = D::mul($this->getAverageDailyUsage(), $lead);
        $withSafety = D::add($demandDuringLead, $this->safety_stock);

        return D::max($withSafety, $this->minimum_stock);
    }

    public function needsReorder(): bool
    {
        return D::cmp($this->n, $this->calculateRop()) <= 0;
    }

    // === STATUS EMPAT WARNA (berurutan, saling lepas) ===

    public function getStockStatusAttribute(): string
    {
        $n   = $this->n;
        $ss  = D::of($this->safety_stock);
        $rop = $this->calculateRop();
        $max = D::of($this->maximum_stock);

        if (D::cmp($n, $ss) <= 0)  return 'mendesak';
        if (D::cmp($n, $rop) <= 0) return 'peringatan';
        if (D::isPos($max) && D::cmp($n, $max) > 0) return 'berlebih';
        return 'aman';
    }

    /** Keterangan penyebab Mendesak · BUKAN warna terpisah. */
    public function getShortageCauseAttribute(): ?string
    {
        if ($this->stock_status !== 'mendesak') return null;

        if (D::cmp($this->s, 0) <= 0) return 'habis_fisik';
        if (D::cmp($this->u, 0) <= 0) return 'habis_layak';
        if (D::cmp($this->n, 0) <= 0) return 'habis_alokasi';
        return 'cadangan_terpakai';
    }

    // === URGENSI PENGADAAN · sumbu TERPISAH dari status bahan ===

    public function getProcurementUrgencyAttribute(): string
    {
        $hasWaitingBatch = DB::table('batch_material_requirements')
            ->where('material_id', $this->id)
            ->where('shortage_quantity', '>', 0)
            ->exists();

        if ($hasWaitingBatch || D::isZero($this->n)) return 'critical';
        if (in_array($this->stock_status, ['mendesak', 'peringatan'], true)) return 'warning';
        return 'normal';
    }

    // === EOQ / LOT-FOR-LOT (Persamaan 2.4) ===

    /** Jumlah transaksi keluar sah dalam jendela pengamatan. */
    public function getRecurringTransactionCount(?int $days = null): int
    {
        $days = $days ?? SystemParameter::int('usage_observation_days', 30);

        return MaterialMovement::where('material_id', $this->id)
            ->where('movement_type', 'out')
            ->whereIn('sub_type', self::USAGE_SUBTYPES)
            ->where('movement_date', '>=', now()->subDays($days)->startOfDay())
            ->count();
    }

    public function isRecurring(): bool
    {
        return $this->getRecurringTransactionCount()
            >= SystemParameter::int('recurring_min_transactions', 8);
    }

    /**
     * EOQ = sqrt(2·D·S / H); D = d_rata × 365; H = holding_cost_rate × harga beli.
     * Bila harga beli 0, ordering_cost 0, atau pola tidak berulang → lot-for-lot (null).
     */
    public function calculateEoq(): ?string
    {
        $orderingCost = SystemParameter::val('ordering_cost', '50000');
        $holdingRate  = SystemParameter::val('holding_cost_rate', '0.20');
        $price        = D::of($this->purchase_price);

        if (!D::isPos($price) || !D::isPos($orderingCost) || !$this->isRecurring()) {
            return null; // lot-for-lot + peringatan (ditangani service)
        }

        $annualDemand = D::mul($this->getAverageDailyUsage(), 365);
        if (!D::isPos($annualDemand)) return null;

        $holding = D::mul($holdingRate, $price);
        if (!D::isPos($holding)) return null;

        $numerator = D::mul(D::mul(2, $annualDemand), $orderingCost);
        $ratio = (float) D::div($numerator, $holding); // sqrt hanya di batas akhir
        return D::of(sqrt($ratio));
    }

    /** MOQ lalu kelipatan; MOQ & kelipatan MENANG atas MAX (Bagian 6). */
    public function applyLotSizing(int|float|string $qty): string
    {
        $q   = D::of($qty);
        $moq = D::of($this->minimum_order_quantity);
        $mul = D::of($this->order_multiple);

        if (D::cmp($q, $moq) < 0) $q = $moq;
        if (D::isPos($mul)) {
            $steps = D::ceilToInt(D::div($q, $mul));
            $q = D::mul($steps, $mul);
        }
        return $q;
    }

    // === KEKURANGAN AGREGAT (pengganti pipeline ganda) ===

    /** Total kekurangan batch menunggu · sumber benar, bukan Σ area_m2 mentah. */
    public function getAggregateShortageAttribute(): string
    {
        $sum = DB::table('batch_material_requirements')
            ->where('material_id', $this->id)
            ->sum('shortage_quantity');

        return D::of($sum);
    }

    /**
     * @deprecated Dipertahankan agar pemanggil lama tidak rusak sampai Kelompok C.
     * Kini mengembalikan kekurangan agregat, BUKAN Σ luas pesanan.
     */
    public function getPipelineDemand(): string
    {
        return $this->aggregate_shortage;
    }

    /**
     * @deprecated N sudah memperhitungkan reservasi; jangan kurangi dua kali.
     */
    public function getNetAvailableStock(): string
    {
        return $this->n;
    }

    /** Muat B untuk banyak bahan sekaligus. Dipanggil di awal render. */
    public static function primeStockCache(array $ids): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        self::$bCache = [];
        self::$stockCacheOn = true;
        if (empty($ids)) return;

        $rows = DB::table('material_batches')
            ->whereIn('material_id', $ids)
            ->where(function ($q) {
                $q->where('status', 'expired')
                  ->orWhere(function ($w) {
                      $w->whereNotNull('expiry_date')->where('expiry_date', '<', now()->toDateString());
                  });
            })
            ->selectRaw('material_id, COALESCE(SUM(remaining_quantity), 0) as s')
            ->groupBy('material_id')
            ->pluck('s', 'material_id');

        foreach ($ids as $id) self::$bCache[$id] = D::of($rows[$id] ?? 0);
    }
}
