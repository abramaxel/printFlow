<?php
$root = __DIR__;
$file = $root . '/app/Livewire/Admin/Dashboard.php';
copy($file, $file . '.bak-csdata');
$L = preg_split('/\r\n|\n/', file_get_contents($file));

// Cari method csData()
$start = -1;
foreach ($L as $i => $l) {
    if (preg_match('/^\s*private\s+function\s+csData\s*\(\s*\)/', $l)) {
        $start = $i;
        break;
    }
}

if ($start < 0) {
    echo "ABORT: method csData() tidak ditemukan\n";
    exit(1);
}

// Cari akhir method (return statement + closing brace)
$end = -1;
$braceCount = 0;
$inMethod = false;
for ($i = $start; $i < count($L); $i++) {
    $braceCount += substr_count($L[$i], '{');
    $braceCount -= substr_count($L[$i], '}');
    if ($braceCount > 0) $inMethod = true;
    if ($inMethod && $braceCount === 0) {
        $end = $i;
        break;
    }
}

echo "Method csData() ditemukan di baris " . ($start + 1) . " - " . ($end + 1) . "\n";

// Buat method baru yang lengkap
$newMethod = [
    '    private function csData(): array',
    '    {',
    '        $me = auth()->user();',
    '        $D = \App\Support\Decimal::class;',
    '',
    '        // Pesanan menunggu invoice',
    '        $waitingInvoice = \App\Models\Order::where("status", "paid")',
    '            ->whereDoesntHave("invoice")',
    '            ->latest("created_at")',
    '            ->take(10)',
    '            ->get();',
    '',
    '        // Pesanan belum bayar',
    '        $unpaidOrders = \App\Models\Order::where("status", "unpaid")',
    '            ->latest("created_at")',
    '            ->take(10)',
    '            ->get();',
    '',
    '        // Pesanan siap dikirim',
    '        $readyOrders = \App\Models\Order::where("status", "shipping")',
    '            ->latest("created_at")',
    '            ->take(10)',
    '            ->get();',
    '',
    '        // Pesanan dalam produksi',
    '        $production = \App\Models\Order::whereIn("status", ["processing", "qc"])',
    '            ->latest("created_at")',
    '            ->take(10)',
    '            ->get();',
    '',
    '        // Statistik untuk tile',
    '        $stats = [',
    '            "waiting" => $waitingInvoice->count(),',
    '            "unpaid" => $unpaidOrders->count(),',
    '            "ready" => $readyOrders->count(),',
    '            "production" => $production->count(),',
    '            "inProduction" => \App\Models\Order::whereIn("status", ["paid", "processing", "qc"])->count(),',
    '            "myCreatedOrders" => \App\Models\Order::where("created_by", $me->id)->count(),',
    '        ];',
    '',
    '        // Pesanan hari ini',
    '        $csToday = \App\Models\Order::whereDate("created_at", today())->count();',
    '',
    '        // Aging bars (untuk grafik)',
    '        $agingBars = [',
    '            "0-7" => \App\Models\Order::where("status", "unpaid")',
    '                ->whereBetween("created_at", [now()->subDays(7), now()])',
    '                ->count(),',
    '            "8-30" => \App\Models\Order::where("status", "unpaid")',
    '                ->whereBetween("created_at", [now()->subDays(30), now()->subDays(8)])',
    '                ->count(),',
    '            "31+" => \App\Models\Order::where("status", "unpaid")',
    '                ->where("created_at", "<", now()->subDays(30))',
    '                ->count(),',
    '        ];',
    '',
    '        return [',
    '            "waitingInvoice" => $waitingInvoice,',
    '            "unpaidOrders" => $unpaidOrders,',
    '            "readyOrders" => $readyOrders,',
    '            "production" => $production,',
    '            "stats" => $stats,',
    '            "csToday" => $csToday,',
    '            "agingBars" => $agingBars,',
    '            "refresh" => false,',
    '            "csHasFilter" => false,',
    '        ];',
    '    }',
];

// Hapus method lama
array_splice($L, $start, $end - $start + 1, $newMethod);

// Tulis file
file_put_contents($file, implode("\n", $L));
echo "OK: method csData() diperbarui dengan " . count($newMethod) . " baris\n";

// Verifikasi
$content = file_get_contents($file);
$hasStats = strpos($content, '"stats" => $stats') !== false;
$hasReadyOrders = strpos($content, 'readyOrders') !== false;
$hasAgingBars = strpos($content, 'agingBars') !== false;

echo ($hasStats ? '  [LULUS] ' : '  [GAGAL] ') . "variabel stats ada di return\n";
echo ($hasReadyOrders ? '  [LULUS] ' : '  [GAGAL] ') . "variabel readyOrders ada\n";
echo ($hasAgingBars ? '  [LULUS] ' : '  [GAGAL] ') . "variabel agingBars ada\n";

if ($hasStats && $hasReadyOrders && $hasAgingBars) {
    echo "\nPATCH CS-DATA: LULUS\n";
} else {
    echo "\nPATCH CS-DATA: GAGAL\n";
    exit(1);
}