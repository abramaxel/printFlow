<?php
// Isi ulang stok + tambah pesanan bersih untuk uji. php seed_stok.php [--go]
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\{Material, Service, ServiceBom, ServiceBomItem, Order, OrderItem};
use App\Services\{MrpEngine, ProductionBatchService};

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$go  = in_array('--go', $argv, true);
$tag = 'STOK' . date('His');

$tplM = Material::where('name', 'like', '%UJI%')->first();
$tplS = Service::where('name', 'like', '%UJI%')->first();
$oids = Order::where('invoice_number', 'like', 'UJI-%')->pluck('id');
$tplO = Order::whereIn('id', $oids)->first();
$tplI = OrderItem::whereIn('order_id', $oids)->first();
foreach (['Material' => $tplM, 'Service' => $tplS, 'Order' => $tplO, 'OrderItem' => $tplI] as $n => $o) {
    if (!$o) { echo "GAGAL: templat $n tidak ada. Jalankan seed_uji.php --go dulu.\n"; exit(1); }
}

$skip = 'S3 area';   // sengaja dibiarkan kosong untuk uji batas keras
$mb   = Schema::getColumnListing('material_batches');

$put = function (array $row) use ($mb) {
    return array_intersect_key($row, array_flip($mb));
};
$mkBatch = function (int $mid, $qty, float $cost) use ($tag, $put) {
    $row = $put([
        'material_id' => $mid,
        'batch_number' => $tag . '-' . strtoupper(substr(md5(uniqid('', true)), 0, 8)),
        'initial_quantity' => $qty, 'remaining_quantity' => $qty,
        'unit_cost' => $cost,
        'received_date' => now()->toDateString(),
        'expiry_date' => now()->addDays(300)->toDateString(),
        'status' => 'active',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('material_batches')->insert($row);
};
$uniq = function ($m, $f, $v) { if (array_key_exists($f, $m->getAttributes())) $m->{$f} = $v; };

echo "=== RENCANA ===\n";
$targets = Material::where('name', 'like', '%UJI%')->orderBy('id')->get();
foreach ($targets as $m) {
    $u = strtolower((string) $m->unit);
    $add = str_contains($u, 'liter') ? 50 : 500;
    $ket = str_contains($m->name, $skip) ? 'DILEWATI (sengaja kosong)' : "+$add";
    echo '  ' . str_pad($m->name, 30) . ' stok=' . str_pad((string) $m->stock, 10) . $ket . "\n";
}
echo "  + 5 pesanan baru T1..T5, masing-masing 4 unit (12 m2)\n";
if (!$go) { echo "\nPRATINJAU. Tambahkan --go.\n"; exit(0); }

try {
DB::transaction(function () use ($targets, $skip, $mkBatch, $tplM, $tplS, $tplO, $tplI, $uniq, $tag) {

    foreach ($targets as $m) {
        if (str_contains($m->name, $skip)) continue;
        $u = strtolower((string) $m->unit);
        $add = str_contains($u, 'liter') ? 50 : 500;
        if ((bool) $m->is_batch_tracked) {
            $mkBatch($m->id, $add, 25000);
            $sum = (float) DB::table('material_batches')->where('material_id', $m->id)->sum('remaining_quantity');
            DB::table('materials')->where('id', $m->id)->update(['stock' => $sum]);
        } else {
            DB::table('materials')->where('id', $m->id)->increment('stock', $add);
        }
    }

    $cid = $tplM->category_id ?? DB::table('categories')->value('id');
    $sid = DB::table('sizes')->value('id');
    $uid = $tplO->user_id;

    $ma = $tplM->replicate();
    $ma->name = "[$tag] area utama"; $ma->unit = 'm2';
    $ma->stock = 0; $ma->stock_reserved = 0;
    $ma->is_batch_tracked = true; $ma->shelf_life_days = 365;
    $uniq($ma, 'slug', $tag . '-a'); $uniq($ma, 'code', $tag . '-A');
    $ma->save();
    $mkBatch($ma->id, 1000, 25000);
    DB::table('materials')->where('id', $ma->id)->update(['stock' => 1000]);

    $ml = $tplM->replicate();
    $ml->name = "[$tag] liter utama"; $ml->unit = 'liter';
    $ml->stock = 0; $ml->stock_reserved = 0;
    $ml->is_batch_tracked = true; $ml->shelf_life_days = 180;
    $uniq($ml, 'slug', $tag . '-l'); $uniq($ml, 'code', $tag . '-L');
    $ml->save();
    $mkBatch($ml->id, 100, 85000);
    DB::table('materials')->where('id', $ml->id)->update(['stock' => 100]);

    $svc = $tplS->replicate();
    $svc->name = "[$tag] Spanduk Uji";
    $uniq($svc, 'slug', $tag . '-s'); $uniq($svc, 'code', $tag . '-S');
    $svc->save();

    $bom = ServiceBom::create([
        'service_id' => $svc->id, 'code' => $tag . '-B', 'name' => 'Resep uji utama',
        'base_unit' => 'm2', 'is_active' => true, 'version' => 1,
    ]);
    ServiceBomItem::create([
        'service_bom_id' => $bom->id, 'material_id' => $ma->id,
        'quantity_per_unit' => '1.0000', 'unit' => 'm2',
        'basis_type' => ServiceBomItem::BASIS_AREA, 'scrap_percentage' => 0,
        'is_primary' => true, 'sort_order' => 1,
    ]);
    ServiceBomItem::create([
        'service_bom_id' => $bom->id, 'material_id' => $ml->id,
        'quantity_per_unit' => '0.0100', 'unit' => 'liter',
        'basis_type' => ServiceBomItem::BASIS_AREA, 'scrap_percentage' => 0,
        'is_primary' => false, 'sort_order' => 2,
    ]);

    $pbs = app(ProductionBatchService::class);
    for ($i = 1; $i <= 5; $i++) {
        $o = $tplO->replicate();
        $o->invoice_number = 'UJI-' . $tag . '-T' . $i;
        $o->status = 'paid';
        $o->save();
        $it = $tplI->replicate();
        $it->order_id = $o->id; $it->service_id = $svc->id; $it->material_id = $ma->id;
        $it->size_id = $sid; $it->quantity = 4; $it->area_m2 = '12.0000';
        $it->save();
        if (Schema::hasTable('order_mrp_states')) {
            $c = Schema::getColumnListing('order_mrp_states');
            $r = [];
            foreach (['order_id' => $o->id, 'payment_verified_at' => now(), 'created_at' => now(), 'updated_at' => now()] as $k => $v)
                if (in_array($k, $c, true)) $r[$k] = $v;
            DB::table('order_mrp_states')->insert($r);
        }
        $pbs->syncItem($it->fresh());
    }

    $eng = app(MrpEngine::class);
    foreach (Order::where('invoice_number', 'like', 'UJI-%')->orderBy('id')->get() as $o) {
        $eng->reserveOrderStock($o);
    }
});
} catch (\Throwable $e) {
    echo "\nGAGAL — seluruh transaksi dibatalkan:\n" . $e->getMessage() . "\n"; exit(1);
}

echo "\n=== BAHAN SESUDAH ===\n";
printf("%-32s %10s %10s %10s\n", 'bahan', 'stok', 'teralokasi', 'N');
foreach (Material::where('name', 'like', '%UJI%')->orWhere('name', 'like', '%STOK%')->orderBy('id')->get() as $m)
    printf("%-32s %10.4f %10.4f %10.4f\n", $m->name, (float) $m->stock, (float) $m->stock_reserved, (float) $m->n);

echo "\n=== PESANAN SIAP UJI ===\n";
foreach (Order::where('invoice_number', 'like', 'UJI-%')->orderBy('id')->get() as $o) {
    $ids = OrderItem::where('order_id', $o->id)->pluck('id');
    $bs = DB::table('production_batches')->whereIn('order_item_id', $ids)->orderBy('id')->get();
    $siap = $bs->where('readiness_status', 'siap_produksi')->count();
    echo '  ' . str_pad($o->invoice_number, 26) . ' status=' . str_pad($o->status, 11)
       . ' batch=' . $bs->count() . ' siap=' . $siap . "\n";
}
echo "\nSELESAI.\n";