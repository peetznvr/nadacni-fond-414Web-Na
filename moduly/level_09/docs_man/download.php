<?php
session_start();

// === TRVALÁ CESTA ===
$docsPath = dirname($_SERVER['DOCUMENT_ROOT']) . '/docs_man/';

// Připojení k DB
require_once $_SERVER['DOCUMENT_ROOT'] . '/config/db.php';

// Ověření přihlášení a levelu
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    die('Přístup odepřen.');
}

$userId = intval($_SESSION['user_id']);
$stmt = $pdo->prepare("SELECT level FROM uzivatele WHERE id = ? AND level IN (9, 10)");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(403);
    die('Nedostatečná oprávnění.');
}

// Získání názvu souboru
$fileName = basename($_GET['file'] ?? '');
if (!$fileName) {
    http_response_code(400);
    die('Chybí název souboru.');
}

$filePath = $docsPath . $fileName;

if (!file_exists($filePath) || !is_file($filePath)) {
    http_response_code(404);
    die('Soubor neexistuje.');
}

// Hlavičky pro download
header('Content-Type: application/octet-stream');
header('Content-Disposition: inline; filename="' . rawurlencode($fileName) . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: private');

readfile($filePath);
exit;