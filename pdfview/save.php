<?php
// save.php - menyimpan overlay ke  <nama-pdf>_translated/pageN/blokM.txt  (+ layout.json)
// Taruh di folder yang sama dengan pdf-translate.html. Folder itu harus bisa ditulis oleh user Apache:
//   sudo chown www-data:www-data /var/www/html        (atau buat folder tes.pdf_translated lalu chown folder itu saja)
// Catatan keamanan: skrip ini tidak memakai login. Pasang hanya di jaringan tepercaya, atau lindungi
// dengan Basic Auth Apache (AuthType Basic) bila server terbuka ke internet.

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function fail($code, $msg) {
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fail(405, 'Gunakan metode POST');

$raw = file_get_contents('php://input');
if ($raw === false || strlen($raw) > 8 * 1024 * 1024) fail(413, 'Data kosong atau lebih dari 8 MB');

$in = json_decode($raw, true);
if (!is_array($in) || !isset($in['name'], $in['files']) || !is_array($in['files'])) fail(400, 'Format data tidak valid');

// nama dasar PDF (mis. "tes.pdf"): huruf/angka/titik/strip/garis bawah/spasi saja
$name = (string)$in['name'];
if ($name !== basename($name)) fail(400, 'Nama berkas tidak valid');
if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._ -]{0,100}$/', $name)) fail(400, 'Nama berkas tidak valid');
if (count($in['files']) < 1 || count($in['files']) > 5000) fail(400, 'Jumlah berkas tidak wajar');

// validasi SEMUA path dulu, baru menulis apa pun
$allowed = '#^(page[1-9][0-9]{0,4}/blok[1-9][0-9]{0,4}(\.translated)?\.txt|layout\.json)$#';
foreach ($in['files'] as $f) {
    if (!is_array($f) || !isset($f['path'], $f['content']) || !is_string($f['path']) || !is_string($f['content'])) {
        fail(400, 'Entri berkas tidak valid');
    }
    if (!preg_match($allowed, $f['path'])) fail(400, 'Path tidak diizinkan: ' . substr($f['path'], 0, 60));
    if (strlen($f['content']) > 1024 * 1024) fail(413, 'Satu berkas lebih dari 1 MB: ' . $f['path']);
}

$root = __DIR__ . '/' . $name . '_translated';
if (!is_dir($root) && !@mkdir($root, 0775, true)) {
    fail(500, 'Tidak bisa membuat folder ' . $name . '_translated. Beri hak tulis pada folder ini untuk user Apache (mis. chown www-data).');
}
if (!is_writable($root)) fail(500, 'Folder ' . $name . '_translated tidak bisa ditulis oleh user Apache');

// tulis berkas baru
$keep = [];
$n = 0;
foreach ($in['files'] as $f) {
    $path = $root . '/' . $f['path'];
    $dir = dirname($path);
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) fail(500, 'Gagal membuat folder ' . dirname($f['path']));
    if (file_put_contents($path, $f['content'], LOCK_EX) === false) fail(500, 'Gagal menulis ' . $f['path']);
    $keep[$path] = true;
    $n++;
}

// hapus blok lama yang sudah tidak ada (hanya berkas yang namanya cocok pola, setelah penulisan sukses)
foreach (glob($root . '/page*', GLOB_ONLYDIR) ?: [] as $d) {
    if (!preg_match('/^page[0-9]+$/', basename($d))) continue;
    foreach (glob($d . '/blok*.txt') ?: [] as $old) {
        if (preg_match('/^blok[0-9]+(\.translated)?\.txt$/', basename($old)) && !isset($keep[$old])) @unlink($old);
    }
    @rmdir($d); // hanya berhasil bila sudah kosong
}

echo json_encode(['ok' => true, 'saved' => $n, 'dir' => $name . '_translated'], JSON_UNESCAPED_UNICODE);
