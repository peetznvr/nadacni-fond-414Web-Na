<?php
session_start();

// Ochrana — jen pro adminy (level >= 10)
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true || ($_SESSION['level'] ?? 0) < 10) {
    die('⚠️ Neoprávněný přístup.');
}

// Načtení konfigurace
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

// Cílová složka pro zálohy
$backupDir = $_SERVER['DOCUMENT_ROOT'] . '/mysql/';

if (!is_dir($backupDir)) {
    die('❌ Složka /mysql/ neexistuje. Vytvoř ji ručně.');
}

if (!is_writable($backupDir)) {
    die('❌ Složka /mysql/ není zapisovatelná. Nastav práva (chmod 777).');
}

// Název souboru
$fileName = 'backup_' . date('Ymd_His') . '.sql';
$filePath = $backupDir . $fileName;

// Získání struktury a dat
try {
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    $backupContent = "/* Záloha databáze - " . date('Y-m-d H:i:s') . " */\n";
    $backupContent .= "/* Vygenerováno skriptem admin_zal_mysql.php */\n\n";

    foreach ($tables as $table) {
        // Struktura tabulky
        $createTable = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
        $backupContent .= "\n--\n-- Struktura tabulky `$table`\n--\n";
        $backupContent .= $createTable[1] . ";\n\n";

        // Data
        $stmt = $pdo->query("SELECT * FROM `$table`");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($rows)) {
            $backupContent .= "--\n-- Data pro tabulku `$table`\n--\n";

            $columns = array_keys($rows[0]);
            $columnList = '`' . implode('`, `', $columns) . '`';

            foreach ($rows as $row) {
                $values = [];
                foreach ($row as $value) {
                    if ($value === null) {
                        $values[] = 'NULL';
                    } else {
                        $values[] = "'" . addslashes($value) . "'";
                    }
                }
                $backupContent .= "INSERT INTO `$table` ($columnList) VALUES (" . implode(', ', $values) . ");\n";
            }
            $backupContent .= "\n";
        }
    }

    // Uložení do souboru
    if (file_put_contents($filePath, $backupContent) === false) {
        die('❌ Nelze zapsat zálohu do: ' . htmlspecialchars($filePath));
    }

    $fileSize = filesize($filePath);
    $humanSize = round($fileSize / 1024, 2) . ' KB';

    echo "<!DOCTYPE html><html><head><title>Záloha DB</title><meta charset='UTF-8'></head><body style='font-family:Arial; padding:30px;'>";
    echo "<h2>✅ Záloha úspěšně vytvořena</h2>";
    echo "<p><strong>Soubor:</strong> " . htmlspecialchars($fileName) . "</p>";
    echo "<p><strong>Velikost:</strong> " . $humanSize . "</p>";
    echo "<p><strong>Cesta:</strong> " . htmlspecialchars($backupDir) . "</p>";
    echo "<br><a href='/mysql/" . htmlspecialchars($fileName) . "' download style='display:inline-block; padding:10px 20px; background:#27ae60; color:white; text-decoration:none; border-radius:4px;'>🔽 Stáhnout zálohu</a>";
    echo " | <a href='javascript:history.back()' style='display:inline-block; padding:10px 20px; background:#3498db; color:white; text-decoration:none; border-radius:4px; margin-left:10px;'>← Zpět</a>";
    echo "</body></html>";

} catch (PDOException $e) {
    die('❌ Chyba: ' . htmlspecialchars($e->getMessage()));
}
?>