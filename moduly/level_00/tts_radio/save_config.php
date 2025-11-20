<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Only POST allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['error' => 'Invalid JSON']);
    exit;
}

// Načti seznam zdrojů
if (!file_exists('sources.json')) {
    echo json_encode(['error' => 'sources.json not found']);
    exit;
}
$sourcesList = json_decode(file_get_contents('sources.json'), true);
if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['error' => 'sources.json is invalid JSON']);
    exit;
}

// Připrav čistá data
$cleanSources = [];
foreach ($sourcesList as $key => $url) {
    $cleanSources[$key] = !empty($input['sources'][$key]);
}

$config = [
    'sources' => $cleanSources,
    'tts_enabled' => !empty($input['tts_enabled'])
];

// Ulož do config.json
file_put_contents('config.json', json_encode($config, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

echo json_encode(['success' => true]);
?>