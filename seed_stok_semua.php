<?php
// Isi stok + harga + ambang untuk SEMUA bahan. php seed_stok_semua.php [--go]
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Material;

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$go   = in_array('--go', $argv, true);
$tag  = 'ISI' . date('His');
$skip = 'S3 area';
$cols = Schema::getColumnListing('materials');
$mb   = Schema::getColumnListing('material_batches');

echo "=== KOLOM BAHAN ===\n" . implode(', ', $cols) . "\n\n";

$hargaCols = array_values(array_intersect(['purchase_price','last_purchase_price','price_per_m2','price','unit_cost'], $cols));
echo 'Kolom harga yang akan diisi: ' . (empty($hargaCols) ? 'TIDAK ADA' : implode(', ', $hargaCols)) . "\n\n";

$profil = function (string $u) {
    $u = strtolower($u);
    if (str_contains($u, 'liter')) return ['add' => 100,  'cost' => 85000, 'min' => 5,  'max' => 200,  'ss' => 2];
    if (str_contains($u, 'pcs'))   return ['add' => 1000, 'cost' => 1500,  'min' => 50, 'max' => 2000, 'ss' => 20];
    return ['add' => 1000, 'cost' => 25000, 'min' => 50, 'max' => 2000, 'ss' => 20];
};

$semua = Material::orderBy('id')->get();
echo "=== RENCANA ===\n";
printf("%-32s %-8s %10s %10s %s\n", 'bahan', 'unit', 'stok kini', 'tambah', 'catatan');
foreach ($semua as $m) {
    $p = $profil((string) $m->unit);
    $lewati = str_contains($m->name, $skip);
    printf("%-32s %-8s %10.2f %10s %s\n", $m->name, $m->unit, (float) $m->stock,
        $lewati ? '-' : $p['add'], $lewati ? 'DILEWATI (uji batas keras)' : '');
}
if (!$go) { echo "\nPRATINJAU. Tambahkan --go.\n"; exit(0); }

try {
DB::transaction(function () use ($semua, $skip, $profil, $mb, $hargaCols, $cols, $tag) {
    foreach ($semua as $m) {
        if (str_contains($m->name, $skip)) continue;
        $p = $profil((string) $m->unit);

        if ((bool) $m->is_batch_tracked) {
            $row = [
                'material_id' => $m->id,
                'batch_number' => $tag . '-' . strtoupper(substr(md5(uniqid('', true)), 0, 8)),
                'initial_quantity' => $p['add'], 'remaining_quantity' => $p['add'],
                'unit_cost' => $p['cost'],
                'received_date' => now()->toDateString(),
                'expiry_date' => now()->addDays(300)->toDateString(),
                'status' => 'active',
                'created_at' => now(), 'updated_at' => now(),
            ];
            DB::table('material_batches')->insert(array_intersect_key($row, array_flip($mb)));
            $sum = (float) DB::table('material_batches')->where('material_id', $m->id)->sum('remaining_quantity');
            DB::table('materials')->where('id', $m->id)->update(['stock' => $sum]);
        } else {
            DB::table('materials')->where('id', $m->id)->increment('stock', $p['add']);
        }

        $upd = [];
        foreach ($hargaCols as $c) {
            $kini = $m->{$c};
            if ($kini === null || (float) $kini == 0.0) $upd[$c] = $p['cost'];
        }
        foreach (['minimum_stock' => $p['min'], 'maximum_stock' => $p['max'], 'safety_stock' => $p['ss']] as $c => $v) {
            if (in_array($c, $cols, true) && (float) ($m->{$c} ?? 0) == 0.0) $upd[$c] = $v;
        }
        if (in_array('lead_time_days', $cols, true) && (int) ($m->lead_time_days ?? 0) === 0) $upd['lead_time_days'] = 3;
        if (!empty($upd)) DB::table('materials')->where('id', $m->id)->update($upd);
    }
});
} catch (\Throwable $e) {
    echo "\nGAGAL — dibatalkan seluruhnya:\n" . $e->getMessage() . "\n"; exit(1);
}

echo "\n=== SESUDAH ===\n";
printf("%-32s %-8s %10s %10s %10s %8s\n", 'bahan', 'unit', 'stok', 'teralokasi', 'N', 'min');
foreach (Material::orderByDesc('stock')->get() as $m)
    printf("%-32s %-8s %10.2f %10.2f %10.2f %8.2f\n", $m->name, $m->unit,
        (float) $m->stock, (float) $m->stock_reserved, (float) $m->n, (float) $m->minimum_stock);
echo "\nSELESAI.\n";