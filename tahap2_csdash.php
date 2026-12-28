<?php
$root = __DIR__;
$cf = $root . '/app/Livewire/Admin/Dashboard.php';
$L = preg_split('/\r\n|\n/', file_get_contents($cf));
echo "=== ISI METHOD csData() ===\n";
$start = -1;
foreach ($L as $i => $l) if (preg_match('/function\s+csData\s*\(/', $l)) { $start = $i; break; }
if ($start < 0) { echo "csData() TIDAK DITEMUKAN!\n"; }
else {
    $d = 0; $st = false;
    for ($j = $start; $j < count($L); $j++) {
        $d += substr_count($L[$j], '{') - substr_count($L[$j], '}');
        if (strpos($L[$j], '{') !== false) $st = true;
        printf("%4d: %s\n", $j + 1, $L[$j]);
        if ($st && $d <= 0) break;
    }
}
echo "\n=== KEMUNCULAN 'stats' DI Dashboard.php ===\n";
foreach ($L as $i => $l) if (stripos($l, 'stats') !== false) printf("%4d: %s\n", $i + 1, trim($l));
echo "\n=== KUNCI YANG DIPERLUKAN BLADE vs ADA DI csData ===\n";
$need = ['stats', 'csToday', 'refresh', 'inProduction', 'myCreatedOrders', 'csHasFilter', 'waitingInvoice', 'agingBars', 'unpaidOrders', 'readyOrders', 'production'];
$body = '';
if ($start >= 0) {
    $d = 0; $st = false;
    for ($j = $start; $j < count($L); $j++) {
        $d += substr_count($L[$j], '{') - substr_count($L[$j], '}');
        if (strpos($L[$j], '{') !== false) $st = true;
        $body .= $L[$j] . "\n";
        if ($st && $d <= 0) break;
    }
}
foreach ($need as $k) {
    $ada = preg_match("/['\"]" . $k . "['\"]\s*=>/", $body);
    echo "  " . ($ada ? 'ADA   ' : 'KURANG') . " : $k\n";
}