<?php
/**
 * === KONFIGURACE A ZÁKLADNÍ NASTAVENÍ ===
 * Načte hlavní config a definuje cestu k dokumentům.
 */

// Zapne zobrazování všech chyb pro ladění
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Cesta k hlavnímu configu (ve webrootu)
$configPath = $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

// Ověříme, že config existuje
if (!file_exists($configPath)) {
    die('<p style="color:red">❌ Config nenalezen: ' . htmlspecialchars($configPath) . '</p>');
}

// Načteme konfiguraci (včetně $pdo a cest)
require_once $configPath;

// Ověříme, že cesta k dokumentům je definována
if (!defined('DOCS_MAN_PATH')) {
    die('<p style="color:red">❌ Konstanta DOCS_MAN_PATH není definována v config.php!</p>');
}

$docsPath = DOCS_MAN_PATH;

// Ověříme, že složka dokumentů existuje
if (!is_dir($docsPath)) {
    die('<p style="color:red">❌ Složka dokumentů neexistuje: ' . htmlspecialchars($docsPath) . '</p>');
}