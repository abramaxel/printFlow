<?php
use Illuminate\Support\Facades\DB;
use App\Models\Order;
use App\Services\MrpEngine;
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== SELARASKAN reserved KUMULATIF ===\n";
foreach (DB::table('batch_material_requirements')->get() as $r) {
    $gross = (float) $r->gross_after_rounding;
    $iss   = (float) $r->issued_quantity;
    $res   = (float) $r->reserved_quantity;
    $baru  = max($res, min($gross, $iss));
    if (abs($baru - $res) > 0.00001) {
        DB::table('batch_material_requirements')->where('id', $r->id)->update(['reserved_quantity' => $baru]);
        echo "  req#{$r->id} batch#{$r->production_batch_id} mat#{$r->material_id}: $res -> $baru\n";
    }
}

echo "\n=== HITUNG ULANG RESERVASI ===\n";
foreach (Order::where('invoice_number', 'like', 'UJI-%')->orderBy('id')->get() as $o) {
    $res = app(MrpEngine::class)->reserveOrderStock($o);
    echo '  ' . $o->invoice_number . ' => ' . json_encode($res) . "\n";
}

echo "\n=== KEADAAN ===\n";
foreach (DB::table('batch_material_requirements')->orderBy('production_batch_id')->orderBy('material_id')->get() as $r)
    echo "  batch#{$r->production_batch_id} mat#{$r->material_id} gross={$r->gross_after_rounding} res={$r->reserved_quantity} iss={$r->issued_quantity} short={$r->shortage_quantity}\n";
foreach (DB::table('materials')->where('name','like','%UJI175358%')->orderBy('id')->get() as $m)
    echo "  {$m->name} stok={$m->stock} teralokasi={$m->stock_reserved}\n";