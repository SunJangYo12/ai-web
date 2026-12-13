
<?php

header('Content-Type: application/json; charset=utf-8');

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['pages'])) {
    http_response_code(400);
    exit(json_encode(['error' => 'Data tidak valid']));
}

$folder = preg_replace('/[^a-zA-Z0-9._-]/', '_',
    basename($data['filename'])) . '_translated';

if (!is_dir($folder)) {
    mkdir($folder, 0755, true);
}

foreach ($data['pages'] as $page) {

    $pageDir = $folder . '/page' . intval($page['number']);

    if (!is_dir($pageDir)) {
        mkdir($pageDir, 0755, true);
    }

    foreach ($page['blocks'] as $index => $block) {

        $content =
            'text_original=' . json_encode(
                $block,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ) . "\n" .
            'text_translate=""' . "\n";

        file_put_contents(
            $pageDir . '/block' . ($index + 1) . '.txt',
            $content
        );
    }
}

echo json_encode([
    'success' => true,
    'folder' => $folder
]);
