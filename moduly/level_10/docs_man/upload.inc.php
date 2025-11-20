<?php
/**
 * === UPLOAD SOUBORU ===
 * Zpracuje nahrání nového souboru do složky docs_man.
 */

if (isset($_POST['upload'])) {
    // Ověříme, že soubor byl nahrán bez chyby
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        die('<p class="error">❌ Chyba při nahrávání souboru.</p>');
    }

    $file = $_FILES['file'];
    $name = basename($file['name']);
    $target = $docsPath . '/' . $name;

    // Ověříme, že soubor neexistuje
    if (file_exists($target)) {
        die('<p class="error">❌ Soubor již existuje.</p>');
    }

    // Přesuneme soubor do cílové složky
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        die('<p class="error">❌ Nelze uložit soubor.</p>');
    }

    // Vytvoříme záznam v databázi
    $stmt = $pdo->prepare("INSERT INTO documents (filename, title, groups) VALUES (?, ?, ?)");
    $stmt->execute([$name, '', json_encode([])]);

    echo '<p class="error" style="color:green">✅ Soubor nahrán: ' . htmlspecialchars($name) . '</p>';
}