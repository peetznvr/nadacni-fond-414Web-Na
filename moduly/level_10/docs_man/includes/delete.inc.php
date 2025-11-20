<?php
/**
 * === SMAZÁNÍ SOUBORU ===
 * Smaže soubor ze systému i z databáze.
 */

if (isset($_GET['delete'])) {
    $file = basename($_GET['delete']);
    // Ověříme, že soubor je povolený
    if (!isset($allowedFiles[$file])) {
        die('<p class="error">❌ Nepovolený soubor.</p>');
    }

    $path = $docsPath . '/' . $file;
    // Ověříme existenci
    if (!file_exists($path) || !is_file($path)) {
        die('<p class="error">❌ Soubor neexistuje.</p>');
    }

    // Smažeme ze systému
    if (!unlink($path)) {
        die('<p class="error">❌ Nelze smazat soubor.</p>');
    }

    // Smažeme z databáze
    $stmt = $pdo->prepare("DELETE FROM documents WHERE filename = ?");
    $stmt->execute([$file]);

    echo '<p class="error" style="color:green">✅ Soubor smazán: ' . htmlspecialchars($file) . '</p>';
    exit;
}