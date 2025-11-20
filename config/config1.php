<?php
// config.php – hlavní veřejný konfigurační soubor

// === 1. DEFINICE PRIVATE_PATH (musí být na začátku!) ===
if (!defined('PRIVATE_PATH')) {
    define('PRIVATE_PATH', dirname($_SERVER['DOCUMENT_ROOT']) . '/');
}

// === 2. CESTA K PRIVATE DB CONFIGU ===
$privateConfigPath = PRIVATE_PATH . 'config/db.php';

if (!file_exists($privateConfigPath)) {
    die('❌ Chyba: Soubor db.php neexistuje na: ' . $privateConfigPath);
}

// === 3. NAČTENÍ NASTAVENÍ DATABÁZE ===
$dbConfig = require $privateConfigPath;

// === 4. PŘIPOJENÍ K DATABÁZI ===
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
    die('⚠️ Chyba připojení k databázi: ' . $e->getMessage());
}

// === 5. NASTAVENÍ PRO NOTIFIKACE (pokud existuje smtp.php) ===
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

$sms_token = ''; // SMS není použito

// ✅ Hotovo – $pdo je připravené, cesty definované.
?>