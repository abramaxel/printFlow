<?php
$root = __DIR__;
$keep = ['artisan', 'composer.json', 'composer.lock', 'package.json', 'package-lock.json', 'phpunit.xml', 'README.md', 'vite.config.js', '.editorconfig', '.gitattributes', '.gitignore', '.env', '.env.example'];
$keepJson = ['composer.json', 'package.json', 'package-lock.json'];
$keepMd = ['README.md', 'CHANGELOG.md', 'LICENSE.md'];
$prefix = '/^(backup[-_]|hapus_|perbaiki_|reset_|seed_|selaraskan|potret|verifikasi_|upgrade_|cek_|batch_|integritas_|status_|toarray|wipe_)/i';
$junk = [];
foreach (scandir($root) as $b) {
    if ($b === '.' || $b === '..') continue;
    $p = "$root/$b";
    if (is_dir($p)) {
        if ($b === 'tools' || preg_match('/^toarray\(\)$/i', $b)) $junk[] = $p;
        continue;
    }
    if (in_array($b, $keep, true)) continue;
    $ext = strtolower(pathinfo($b, PATHINFO_EXTENSION));
    if ($ext === 'php') { $junk[] = $p; continue; }
    if ($ext === 'json' && !in_array($b, $keepJson, true)) { $junk[] = $p; continue; }
    if ($ext === 'md' && !in_array($b, $keepMd, true)) { $junk[] = $p; continue; }
    if ($ext === 'sql') { $junk[] = $p; continue; }
    if (preg_match($prefix, $b)) $junk[] = $p;
}
echo "=== DITEMUKAN " . count($junk) . " ITEM ===\n";
foreach ($junk as $p) echo "  " . (is_dir($p) ? '[DIR] ' : '[file] ') . basename($p) . "\n";
if (!$junk) { echo "Root sudah bersih.\n"; }
$q = dirname($root) . '/_cleanup_backup_20261221';
$moved = 0;
foreach ($junk as $p) {
    $dest = $q . '/' . basename($p);
    if (rename($p, $dest)) $moved++; else echo "  GAGAL: " . basename($p) . "\n";
}
echo "Dikarantina: $moved / " . count($junk) . " -> $q\n";
exec('git add -A 2>&1', $ga, $r1);
exec('git commit -m "Bersihkan root: hapus skrip uji, backup data, audit json, folder tools; root hanya berkas standar Laravel" 2>&1', $gc, $r2);
echo implode("\n", array_slice($gc, 0, 3)) . "\n";
exec('git status --short 2>&1', $gs, $r3);
echo "Sisa perubahan belum commit: " . count($gs) . "\n";