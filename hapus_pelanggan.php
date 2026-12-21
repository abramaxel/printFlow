<?php
// Hapus SEMUA data pelanggan (akun customer + seluruh transaksi miliknya).
// Master & akun staf DIPERTAHANKAN. php hapus_pelanggan.php = pratinjau; --go = eksekusi.
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$go = in_array('--go', $argv, true);

$trx = ['order_items','orders','invoices','payments','payment_proofs','production_batches','batch_material_issues','material_requirements','qc_inspections','order_deliveries','material_movements','material_batches','purchase_request_items','purchase_requests','purchase_receipt_items','purchase_receipts','stock_opname_items','stock_opnames','order_histories','order_status_histories','decision_overrides','production_incidents','order_mrp_states','password_reset_otps','email_verification_otps','email_change_requests'];
$master = ['categories','services','sizes','materials','suppliers','service_boms','service_bom_items','system_parameters','processing_durations','shop_settings'];

echo "=== CEK: AKUN PELANGGAN (akan dihapus) ===\n";
$cust = DB::table('users')->where('role', 'customer')->orderBy('id')->get();
echo "jumlah pelanggan = " . count($cust) . "\n";
foreach ($cust as $u) {
    $oc = DB::table('orders')->where('user_id', $u->id)->count();
    echo "  user#{$u->id} guest=" . var_export($u->is_guest, true) . " {$u->name} | {$u->email} | " . ($u->phone ?? '-') . " | orders={$oc}\n";
}
echo "=== CEK: AKUN STAF (dipertahankan) ===\n";
foreach (DB::table('users')->where('role', '!=', 'customer')->orderBy('id')->get() as $u) echo "  user#{$u->id} role={$u->role} {$u->name}\n";
echo "=== CEK: LAPISAN TRANSAKSI (akan dikosongkan) ===\n";
$total = 0;
foreach ($trx as $t) { if (!Schema::hasTable($t)) continue; $c = DB::table($t)->count(); $total += $c; if ($c) echo '  ' . str_pad($t, 30) . $c . "\n"; }
echo '  ' . str_pad('TOTAL BARIS', 30) . $total . "\n";
echo "=== CEK: MASTER (dipertahankan) ===\n";
foreach ($master as $t) { if (Schema::hasTable($t)) echo '  ' . str_pad($t, 30) . DB::table($t)->count() . "\n"; }

if (!$go) { echo "\nPRATINJAU SAJA. Jalankan: php hapus_pelanggan.php --go\n"; exit(0); }

/* backup semua tabel */
$backup = [];
foreach (DB::select("select table_name from information_schema.tables where table_schema='public' and table_type='BASE TABLE' order by table_name") as $t) {
    $n = $t->table_name; $backup[$n] = DB::table($n)->get()->toArray();
}
$file = __DIR__ . '/backup_pelanggan_' . date('Ymd_His') . '.json';
file_put_contents($file, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo "OK: backup -> " . basename($file) . "\n";

DB::transaction(function () use ($trx) {
    $ada = array_values(array_filter($trx, fn ($t) => Schema::hasTable($t)));
    if ($ada) DB::statement('TRUNCATE TABLE ' . implode(', ', $ada) . ' RESTART IDENTITY CASCADE');
    DB::table('users')->where('role', 'customer')->delete();
    if (Schema::hasTable('materials')) DB::table('materials')->update(['stock' => 0, 'stock_reserved' => 0]);
});
echo "SELESAI: pelanggan + transaksi dihapus; master & staf aman; saldo bahan direset 0.\n";
echo "Sisa pelanggan = " . DB::table('users')->where('role', 'customer')->count() . "; sisa orders = " . DB::table('orders')->count() . "\n";