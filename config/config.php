<?php
// config.php – hlavní konfigurační soubor

// === 1. PRIVATE_PATH = rodičovský adresář kořene webu (g:/) ===
if (!defined('PRIVATE_PATH')) {
    define('PRIVATE_PATH', dirname($_SERVER['DOCUMENT_ROOT']) . '/');
}

// === 2. DOCS_MAN_PATH = složka VEDLE www (g:/docs_man) ===
if (!defined('DOCS_MAN_PATH')) {
    define('DOCS_MAN_PATH', PRIVATE_PATH . 'docs_man');
}

// === 3. CESTA K db.php ===
$privateConfigPath = PRIVATE_PATH . 'config/db.php';

if (!file_exists($privateConfigPath)) {
    die('❌ Chyba: Soubor db.php neexistuje na: ' . htmlspecialchars($privateConfigPath));
}

// === 4. NAČTENÍ DATABÁZE ===
$dbConfig = require $privateConfigPath;

// === 5. PŘIPOJENÍ K DATABÁZI ===
try {
    $pdo = new PDO(
        "mysql:host={$dbConfig['host']};dbname={$dbConfig['dbname']};charset={$dbConfig['charset']}",
        $dbConfig['username'],
        $dbConfig['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die('⚠️ Chyba připojení k databázi: ' . htmlspecialchars($e->getMessage()));
}

// === 6. SMTP (volitelné) ===
$smtp_config_path = PRIVATE_PATH . 'config/smtp.php';
if (file_exists($smtp_config_path)) {
    $smtp_config = require $smtp_config_path;
    $smtp_host = $smtp_config['host'] ?? 'smtp.forpsi.com';
    $smtp_port = $smtp_config['port'] ?? 587;
    $smtp_user = $smtp_config['username'] ?? '';
    $smtp_pass = $smtp_config['password'] ?? '';
} else {
    $smtp_host = $smtp_port = $smtp_user = $smtp_pass = '';
}

$sms_token = '';

// ✅ Hotovo – vše je správně nastaveno pro tvou strukturu.
?>