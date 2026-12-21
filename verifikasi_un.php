<?php
use Illuminate\Support\Facades\DB;
use App\Models\Material;
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== PULIHKAN BATCH YANG SUDAH DIAMBIL PENUH ===\n";
foreach (DB::table('production_batches')->whereIn('status', ['in_progress','in_production'])->get() as $b) {
    $reqs = DB::table('batch_material_requirements')->where('production_batch_id', $b->id)->get();
    if ($reqs->isEmpty()) continue;
    $penuh = $reqs->every(fn ($r) => (float) $r->issued_quantity >= (float) $r->gross_after_rounding);
    if (!$penuh) continue;
    DB::table('batch_material_requirements')->where('production_batch_id', $b->id)->update(['shortage_quantity' => 0]);
    DB::table('production_batches')->where('id', $b->id)->update(['readiness_status' => 'siap_produksi']);
    echo "  dipulihkan: {$b->batch_number}\n";
}

echo "\n=== VERIFIKASI PERSAMAAN 4.1 DAN 4.2 ===\n";
printf("%-30s %8s %8s %8s %8s %10s %10s\n", 'bahan', 'S', 'B', 'U', 'R', 'N_hitung', 'N_model');
foreach (Material::where('name', 'like', '%UJI%')->orderBy('id')->get() as $m) {
    $S = (float) DB::table('material_batches')->where('material_id', $m->id)->sum('remaining_quantity');
    if (!(bool) $m->is_batch_tracked) $S = (float) $m->stock;
    $B = (float) DB::table('material_batches')->where('material_id', $m->id)
        ->where(function ($q) { $q->where('expiry_date', '<', now()->toDateString())->orWhereIn('status', ['expired','blocked']); })
        ->sum('remaining_quantity');
    $U = $S - $B;
    $R = (float) $m->stock_reserved;
    $N = $U - $R;
    printf("%-30s %8.4f %8.4f %8.4f %8.4f %10.4f %10.4f\n", $m->name, $S, $B, $U, $R, $N, (float) $m->n);
}