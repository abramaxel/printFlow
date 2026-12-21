<?php
// Backup lalu kosongkan lapisan transaksi. Master dipertahankan.
// Pakai: php reset_uji.php        -> pratinjau saja
//        php reset_uji.php --go   -> benar-benar mengosongkan
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$go = in_array('--go', $argv, true);

$trx = [
    'batch_material_issues', 'batch_material_requirements',
    'qc_inspections', 'order_deliveries', 'production_status_histories',
    'production_batches', 'production_incidents',
    'material_reservations', 'material_movements', 'material_batches',
    'material_status_snapshots', 'non_production_issues',
    'purchase_receipt_items', 'purchase_receipts',
    'purchase_request_histories', 'purchase_requests',
    'stock_opname_items', 'stock_opnames',
    'order_mrp_states', 'order_histories', 'order_items',
    'invoices', 'payments', 'orders',
    'decision_overrides', 'system_parameter_histories',
    'user_email_histories', 'email_change_requests',
    'email_verification_otps', 'password_reset_otps', 'password_reset_tokens',
    'notifications', 'sessions', 'jobs', 'job_batches', 'failed_jobs',
    'cache', 'cache_locks',
];

$skip = ['cache','cache_locks','sessions','jobs','failed_jobs','job_batches','migrations'];
$all = DB::select("select table_name from information_schema.tables where table_schema='public' and table_type='BASE TABLE' order by table_name");

$dump = [];
foreach ($all as $t) {
    $n = $t->table_name;
    if (in_array($n, $skip, true)) continue;
    $dump[$n] = DB::table($n)->get()->toArray();
}
$file = __DIR__ . '/backup-sebelum-reset-' . date('Ymd-His') . '.json';
file_put_contents($file, json_encode($dump, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo 'BACKUP: ' . basename($file) . ' (' . round(filesize($file) / 1024) . " KB)\n\n";

echo "AKAN DIKOSONGKAN:\n";
$total = 0;
foreach ($trx as $n) {
    if (!Schema::hasTable($n)) continue;
    $c = DB::table($n)->count();
    $total += $c;
    if ($c > 0) echo '  ' . str_pad($n, 34) . $c . "\n";
}
echo '  ' . str_pad('TOTAL BARIS', 34) . $total . "\n\n";

echo "DIPERTAHANKAN:\n";
foreach (['users','categories','services','sizes','materials','suppliers','service_boms','service_bom_items','system_parameters','processing_durations','shop_settings'] as $n) {
    if (Schema::hasTable($n)) echo '  ' . str_pad($n, 34) . DB::table($n)->count() . "\n";
}

if (!$go) { echo "\nPRATINJAU SAJA. Tambahkan --go untuk mengosongkan.\n"; exit(0); }

$ada = array_values(array_filter($trx, fn ($n) => Schema::hasTable($n)));
DB::statement('TRUNCATE TABLE ' . implode(', ', $ada) . ' RESTART IDENTITY CASCADE');
DB::table('materials')->update(['stock' => 0, 'stock_reserved' => 0]);

echo "\nSELESAI. Lapisan transaksi kosong, saldo bahan direset ke 0.\n";