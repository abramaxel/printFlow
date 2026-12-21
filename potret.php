<?php
use Illuminate\Support\Facades\DB;
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$f = $argv[1] ?? 'S1';
$o = DB::table('orders')->where('invoice_number', 'like', '%' . $f)->first();
if (!$o) { echo "invoice '$f' tidak ditemukan\n"; exit(1); }

echo "ORDER {$o->invoice_number}  status={$o->status}\n";
$items = DB::table('order_items')->where('order_id', $o->id)->get();
$bids = [];
foreach ($items as $it) {
    echo "  item#{$it->id} qty={$it->quantity} area={$it->area_m2}\n";
    foreach (DB::table('production_batches')->where('order_item_id', $it->id)->orderBy('id')->get() as $b) {
        $bids[] = $b->id;
        echo "    {$b->batch_number} qty={$b->quantity} status={$b->status} siap={$b->readiness_status} siklus={$b->rework_cycle} lulus={$b->qc_passed_quantity} cacat={$b->qc_defect_pending}\n";
        foreach (DB::table('batch_material_requirements')->where('production_batch_id', $b->id)->orderBy('material_id')->get() as $r)
            echo "      mat#{$r->material_id} gross={$r->gross_after_rounding} res={$r->reserved_quantity} iss={$r->issued_quantity} short={$r->shortage_quantity}\n";
        foreach (DB::table('qc_inspections')->where('production_batch_id', $b->id)->orderBy('cycle_number')->get() as $c)
            echo "      QC#{$c->cycle_number} periksa={$c->inspected_quantity} lulus={$c->passed_quantity} cacat={$c->defect_quantity}\n";
        foreach (DB::table('order_deliveries')->where('production_batch_id', $b->id)->orderBy('id')->get() as $d)
            echo "      KIRIM {$d->delivery_code} qty={$d->delivered_quantity} siklus={$d->qc_cycle_tag}\n";
    }
}
$mids = DB::table('batch_material_requirements')->whereIn('production_batch_id', $bids)->distinct()->pluck('material_id');
foreach (DB::table('materials')->whereIn('id', $mids)->orderBy('id')->get() as $m)
    echo "  BAHAN {$m->name} stok={$m->stock} teralokasi={$m->stock_reserved}\n";
echo "KEPUTUSAN:\n";
foreach (DB::table('decision_overrides')->orderBy('id')->get() as $d)
    echo "  {$d->warning_code} {$d->entity_type}#{$d->entity_id} alasan={$d->reason}\n";