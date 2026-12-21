<?php
use Illuminate\Support\Facades\DB;
use App\Models\Order;
use App\Services\MrpEngine;
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$eng = app(MrpEngine::class);
foreach (Order::where('invoice_number', 'like', 'UJI-%')->orderBy('id')->get() as $o) {
    $res = $eng->reserveOrderStock($o);
    echo $o->invoice_number . ' => ' . json_encode($res) . "\n";
}

echo "\nKEBUTUHAN:\n";
foreach (DB::table('batch_material_requirements')->orderBy('production_batch_id')->get() as $r)
    echo "  batch#{$r->production_batch_id} mat#{$r->material_id} gross={$r->gross_after_rounding} reserved={$r->reserved_quantity} shortage={$r->shortage_quantity}\n";
echo "BATCH:\n";
foreach (DB::table('production_batches')->orderBy('id')->get() as $b)
    echo "  {$b->batch_number} status={$b->status} kesiapan={$b->readiness_status}\n";
echo "BAHAN:\n";
foreach (DB::table('materials')->where('name', 'like', '%UJI%')->orderBy('id')->get() as $m)
    echo "  {$m->name} stok={$m->stock} teralokasi={$m->stock_reserved}\n";