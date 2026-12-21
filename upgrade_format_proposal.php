<?php
$f = __DIR__ . '/buat_proposal_word.php';
if (!is_file($f)) { echo "Generator tidak ditemukan.\n"; exit(1); }
$t = file_get_contents($f);
$isOld = !str_contains($t, 'WordSection2');
echo "Versi generator terbaca: " . ($isOld ? "LAMA" : "BARU") . "\n";

$newStyle = <<<'CSS'
<style>
@page WordSection1 { size:21cm 29.7cm; margin:3cm 3cm 3cm 4cm; mso-page-orientation:portrait; mso-header-margin:1.5cm; mso-footer-margin:1.5cm; mso-title-page:yes; mso-footer-data:"&amp;C&amp;P"; }
@page WordSection2 { size:21cm 29.7cm; margin:3cm 3cm 3cm 4cm; mso-page-orientation:portrait; mso-header-margin:1.5cm; mso-footer-margin:1.5cm; mso-footer-data:"&amp;C&amp;P"; }
div.WordSection1 { page:WordSection1; }
div.WordSection2 { page:WordSection2; }
body { font-family:'Times New Roman',serif; font-size:12pt; color:#000; }
p { font-family:'Times New Roman',serif; font-size:12pt; line-height:150%; margin:0 0 6pt 0; text-align:justify; text-indent:1cm; }
h1 { font-family:'Times New Roman',serif; font-size:14pt; font-weight:bold; text-transform:uppercase; text-align:center; line-height:150%; margin:0 0 18pt 0; text-indent:0; }
h2 { font-family:'Times New Roman',serif; font-size:12pt; font-weight:bold; text-align:left; line-height:150%; margin:14pt 0 6pt 0; text-indent:0; }
h3 { font-family:'Times New Roman',serif; font-size:12pt; font-weight:bold; text-align:left; line-height:150%; margin:10pt 0 6pt 0; text-indent:0; }
ol,ul { margin:0 0 6pt 0; padding-left:1.27cm; }
li { font-family:'Times New Roman',serif; font-size:12pt; line-height:150%; margin:0 0 6pt 0; text-align:justify; text-indent:0; }
table { border-collapse:collapse; width:100%; margin:6pt 0 12pt 0; }
th,td { font-family:'Times New Roman',serif; font-size:10pt; line-height:115%; border:1px solid #000; padding:3pt 5pt; vertical-align:top; text-align:left; text-indent:0; }
th { background:#e8e8e8; font-weight:bold; }
p.tbl-title { font-family:'Times New Roman',serif; font-size:10pt; font-weight:bold; text-align:center; line-height:115%; margin:12pt 0 4pt 0; text-indent:0; }
p.fig-cap { font-family:'Times New Roman',serif; font-size:10pt; text-align:center; line-height:115%; margin:4pt 0 12pt 0; text-indent:0; }
p.figph { border:1px dashed #888; padding:24pt; text-align:center; color:#555; font-style:italic; font-size:10pt; margin:10pt 0 4pt 0; text-indent:0; }
p.ref { font-size:12pt; line-height:150%; text-indent:-1.27cm; margin-left:1.27cm; text-align:left; margin-bottom:6pt; }
.cover p { text-align:center; text-indent:0; line-height:150%; }
p.cv-title { font-size:14pt; font-weight:bold; line-height:150%; margin-top:36pt; }
p.cv-sub { font-size:13pt; font-weight:bold; margin-top:18pt; }
p.cv-line { font-size:12pt; margin:2pt 0; }
p.cv-spacer { margin:0; }
</style>
CSS;

$t = preg_replace_callback('/<style>.*?<\/style>/s', fn() => $newStyle, $t, 1, $nStyle);

if ($isOld) {
    $oldBr = '<br clear="all" style="page-break-before:always" />';
    $newBr = "</div>\n" . '<br clear="all" style="mso-special-character:line-break;page-break-before:always" />' . "\n" . '<div class="WordSection2">';
    $p = strpos($t, $oldBr);
    if ($p !== false) { $t = substr_replace($t, $newBr, $p, strlen($oldBr)); }
}

$figmap = [
    '4.1' => 'Use Case Diagram Sistem Informasi Perencanaan Kebutuhan Bahan Baku',
    '4.2' => 'Diagram Konteks DFD Level 0',
    '4.3' => 'Data Flow Diagram Level 1',
    '4.4' => 'Data Flow Diagram Level 2 Proses Inti',
    '4.5' => 'Wireframe Dasbor Pemilik Usaha',
    '4.6' => 'Wireframe Formulir Penerimaan Barang',
    '4.7' => 'Wireframe Halaman Ambil Bahan Produksi',
    '4.8' => 'Wireframe Halaman Penghitungan Fisik',
];

$comb = '<p class="figph">[Gambar 4.5 sampai 4.8. Wireframe per peran, disisipkan kemudian]</p>';
if (str_contains($t, $comb)) {
    $rep = '';
    foreach (['4.5', '4.6', '4.7', '4.8'] as $n) {
        $rep .= '<p class="figph">[Tempat Gambar ' . $n . '. Sisipkan wireframe di sini]</p>' . "\n"
              . '<p class="fig-cap">Gambar ' . $n . ' ' . $figmap[$n] . '</p>' . "\n";
    }
    $t = str_replace($comb, $rep, $t);
}

$t = preg_replace_callback('/<p class="figph">\[Gambar (\d+\.\d+)\. ([^\]]+)\]<\/p>/', function ($m) use ($figmap) {
    $n = $m[1];
    $title = $figmap[$n] ?? $m[2];
    return '<p class="figph">[Tempat Gambar ' . $n . '. Sisipkan gambar di sini]</p>' . "\n"
         . '<p class="fig-cap">Gambar ' . $n . ' ' . $title . '</p>';
}, $t);

$t = preg_replace('/(Tabel \d+\.\d+)\.\s+/', '$1 ', $t);

$lead = [
    '1.1' => 'Hasil pembandingan cakupan proses bisnis dirangkum pada Tabel 1.1.',
    '2.1' => 'Pemetaan pelaku operasional ke peran sistem dirangkum pada Tabel 2.1.',
    '2.2' => 'Kondisi tiap tahap beserta keterbatasannya dirangkum pada Tabel 2.2.',
    '3.1' => 'Tahapan pelaksanaan beserta luaran tiap tahap dirangkum pada Tabel 3.1.',
    '3.2' => 'Kebutuhan minimum tiap lingkungan eksekusi dirangkum pada Tabel 3.2.',
    '3.3' => 'Besaran yang diverifikasi beserta kriteria kesesuaiannya dirangkum pada Tabel 3.3.',
    '3.4' => 'Kelompok skenario pengujian dirangkum pada Tabel 3.4.',
    '3.5' => 'Jadwal pelaksanaan beserta status tiap pekerjaan dirangkum pada Tabel 3.5.',
    '4.1' => 'Rincian kelompok data dirangkum pada Tabel 4.1.',
    '4.2' => 'Persamaan dasar perhitungan dirangkum pada Tabel 4.2.',
    '4.3' => 'Pemetaan tingkat status dan warna dirangkum pada Tabel 4.3.',
    '4.4' => 'Daftar use case aktif dirangkum pada Tabel 4.4.',
    '4.5' => 'Relasi antar use case dirangkum pada Tabel 4.5.',
    '4.6' => 'Struktur tabel modul perencanaan dan pengadaan dirangkum pada Tabel 4.6.',
    '4.7' => 'Matriks hak akses dan fokus antarmuka dirangkum pada Tabel 4.7.',
];
$added = 0;
foreach ($lead as $num => $sent) {
    if (str_contains($t, $sent)) continue;
    $needle = '<p class="tbl-title">Tabel ' . $num . ' ';
    $p = strpos($t, $needle);
    if ($p !== false) { $t = substr_replace($t, '<p>' . $sent . '</p>' . "\n", $p, 0); $added++; }
}

$tail = <<<'PHP'
$out = __DIR__ . '/Proposal-Kolokium-MRP-MurniJaya-' . date('Ymd-His') . '.doc';
$ok = @file_put_contents($out, $html);
if ($ok === false) {
    echo "GAGAL menulis berkas. Tutup Microsoft Word yang sedang membuka berkas .doc, lalu jalankan ulang.\n";
    exit(1);
}
echo "BERKAS DIBUAT: " . $out . "\n";
echo "Ukuran: " . number_format(filesize($out) / 1024, 1) . " KB\n";
echo "Buka dengan Microsoft Word, lalu Save As ke format .docx\n";
PHP;

$p = strpos($t, '$out = __DIR__');
if ($p === false) { echo "Blok keluaran tidak ditemukan.\n"; exit(1); }
$t = substr($t, 0, $p) . $tail . "\n";

file_put_contents($f, $t);
echo "CSS diganti: " . $nStyle . " | Kalimat perujuk tabel ditambah: " . $added . "\n";
echo "Blok keluaran diperbaiki: nama berkas unik dan penulisan diverifikasi.\n";