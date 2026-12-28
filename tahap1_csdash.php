<?php
$root = __DIR__;
echo "=== A. KOMPONEN YANG MERENDER cs-dashboard ===\n";
$comp = null;
foreach (glob($root . '/app/Livewire/**/*.php') as $f) {
    if (strpos(file_get_contents($f), 'cs-dashboard') !== false) { $comp = $f; echo "  KETEMU: " . str_replace($root . '/', '', $f) . "\n"; }
}
if ($comp) {
    $L = preg_split('/\r\n|\n/', file_get_contents($comp));
    foreach ($L as $i => $l) if (preg_match('/^\s*public\s+/', $l)) printf("%4d: %s\n", $i + 1, trim($l));
    echo "--- render() ---\n";
    for ($i = 0; $i < count($L); $i++) {
        if (preg_match('/function\s+render\s*\(/', $L[$i])) {
            $d = 0; $st = false;
            for ($j = $i; $j < count($L); $j++) {
                $d += substr_count($L[$j], '{') - substr_count($L[$j], '}');
                if (strpos($L[$j], '{') !== false) $st = true;
                printf("%4d: %s\n", $j + 1, $L[$j]);
                if ($st && $d <= 0) break;
            }
            break;
        }
    }
}
echo "\n=== B. KEPALA BLADE cs-dashboard (baris 1-60) ===\n";
$bf = $root . '/resources/views/livewire/admin/cs-dashboard.blade.php';
$L = preg_split('/\r\n|\n/', file_get_contents($bf));
for ($j = 0; $j < min(60, count($L)); $j++) printf("%4d: %s\n", $j + 1, $L[$j]);
echo "\n=== C. VARIABEL YANG DIPAKAI BLADE ===\n";
$seen = [];
foreach ($L as $i => $l) {
    if (preg_match_all('/\$[a-zA-Z_]\w*/', $l, $m)) {
        foreach ($m[0] as $v) {
            if (!isset($seen[$v]) && !in_array($v, ['$i', '$j', '$k', '$loop'])) { $seen[$v] = $i + 1; }
        }
    }
}
foreach ($seen as $v => $line) echo "  $v (pertama di baris $line)\n";