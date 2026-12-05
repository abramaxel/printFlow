<?php

namespace App\Services;

use App\Models\Material;
use App\Models\MaterialBatch;
use App\Support\StockMetrics;
use Carbon\Carbon;

class StockValueReportService
{
    /** Baca-saja. Valuasi pakai harga beli; metrik stok dari StockMetrics. */
    public function build(): array
    {
        $materials = Material::with('category')->where('is_active', true)->orderBy('name')->get();
        $metrics = StockMetrics::forMaterials($materials);

        $rows = $materials->map(function ($m) use ($metrics) {
            $mt = $metrics[$m->id] ?? [];
            $pp = (float) $m->purchase_price;
            $s = (float) ($mt['s'] ?? 0); $u = (float) ($mt['u'] ?? 0);
            $b = (float) ($mt['b'] ?? 0); $r = (float) ($mt['r'] ?? 0); $n = (float) ($mt['n'] ?? 0);
            return [
                'id' => $m->id, 'name' => $m->name, 'category' => $m->category?->name ?? '-',
                'unit' => $m->unit, 's' => $s, 'u' => $u, 'b' => $b, 'r' => $r, 'n' => $n,
                'status' => $mt['status'] ?? '-', 'pp' => $pp,
                'nilai_stok' => round($s * $pp, 2),
                'nilai_usable' => round($u * $pp, 2),
                'nilai_blok' => round($b * $pp, 2),
            ];
        });

        $perCategory = $rows->groupBy('category')->map(fn($g) => [
            'name' => $g->first()['category'], 'bahan' => $g->count(),
            'nilai_stok' => round($g->sum('nilai_stok'), 2),
            'nilai_usable' => round($g->sum('nilai_usable'), 2),
            'nilai_blok' => round($g->sum('nilai_blok'), 2),
        ])->sortByDesc('nilai_usable')->values();

        $today = now()->toDateString();
        $badBatches = MaterialBatch::with('material')
            ->where('remaining_quantity', '>', 0)
            ->where(function ($q) use ($today) {
                $q->whereIn('status', ['expired', 'blocked'])
                  ->orWhere(fn($w) => $w->whereNotNull('expiry_date')->where('expiry_date', '<', $today));
            })->get()
            ->map(fn($b) => [
                'batch' => $b->batch_number, 'material' => $b->material?->name ?? '-',
                'remaining' => (float) $b->remaining_quantity, 'unit_cost' => (float) $b->unit_cost,
                'nilai' => round((float) $b->remaining_quantity * (float) $b->unit_cost, 2),
                'expiry' => $b->expiry_date ? Carbon::parse($b->expiry_date)->toDateString() : null,
                'status' => $b->status,
            ])->sortByDesc('nilai')->values();

        return [
            'generated_at' => now(),
            'summary' => [
                'bahan' => $rows->count(),
                'nilai_stok' => round($rows->sum('nilai_stok'), 2),
                'nilai_usable' => round($rows->sum('nilai_usable'), 2),
                'nilai_blok' => round($rows->sum('nilai_blok'), 2),
                'batch_bermasalah' => $badBatches->count(),
                'nilai_batch_bermasalah' => round($badBatches->sum('nilai'), 2),
            ],
            'per_category' => $perCategory,
            'rows' => $rows->sortByDesc('nilai_usable')->values(),
            'bad_batches' => $badBatches,
        ];
    }
}