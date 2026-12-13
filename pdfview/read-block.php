<?php

$pdf = $_GET['pdf'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 0;
$block = isset($_GET['block']) ? (int)$_GET['block'] : 0;

$base = realpath('/');

$path = $pdf.'_translated/page' . $page .
        '/block' . $block . '.txt';

if (!is_file($path) || !is_readable($path)) {
    http_response_code(404);
    exit('Block not found');
}

$content = file_get_contents($path);

$original = '';
$translated = '';

foreach (preg_split('/\r?\n/', $content) as $line) {
    if (strpos($line, 'text_original=') === 0) {
        $original = json_decode(
            substr($line, strlen('text_original='))
        );
    }

    if (strpos($line, 'text_translate=') === 0) {
        $translated = json_decode(
            substr($line, strlen('text_translate='))
        );
    }
}

header('Content-Type: application/json; charset=utf-8');

echo json_encode([
    'text_original' => $original,
    'text_translate' => $translated
], JSON_UNESCAPED_UNICODE);
