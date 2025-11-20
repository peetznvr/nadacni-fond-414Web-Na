<?php
/**
 * === DATABÁZE – TABULKA A NAČTENÍ DAT ===
 * Vytvoří tabulku, pokud neexistuje, a načte data.
 */

// Vytvoří tabulku documents, pokud neexistuje
$stmt = $pdo->prepare("CREATE TABLE IF NOT EXISTS `documents` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `filename` VARCHAR(255) NOT NULL UNIQUE,
    `title` VARCHAR(255) DEFAULT '',
    `groups` JSON DEFAULT NULL,
    `system` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");
$stmt->execute();

// Načte všechny záznamy z DB
$stmt = $pdo->prepare("SELECT * FROM documents ORDER BY created_at DESC");
$stmt->execute();
$dbDocs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Vytvoří mapu: filename → záznam
$dbMap = [];
foreach ($dbDocs as $doc) {
    $dbMap[$doc['filename']] = $doc;
}