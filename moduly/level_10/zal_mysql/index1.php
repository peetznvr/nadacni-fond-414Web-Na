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

// Zpracování uploadu a obnovy DB
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['sql_file'])) {
    $file = $_FILES['sql_file'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $message = '❌ Chyba při nahrávání souboru.';
    } elseif (!str_ends_with(strtolower($file['name']), '.sql')) {
        $message = '❌ Povoleny jsou pouze soubory s příponou .sql';
    } else {
        $tmpPath = $file['tmp_name'];
        $sqlContent = file_get_contents($tmpPath);

        if ($sqlContent === false) {
            $message = '❌ Nelze přečíst obsah souboru.';
        } else {
            try {
                // Rozdělení SQL na jednotlivé příkazy (podle středníků)
                $commands = preg_split('/;(?=\s*(?:--|$|\s*$|\/\*|\*\/))/m', $sqlContent);
                $pdo->beginTransaction();

                foreach ($commands as $command) {
                    $command = trim($command);
                    if ($command !== '' && !preg_match('/^\s*(--|#)/', $command)) {
                        $pdo->exec($command);
                    }
                }

                $pdo->commit();
                $message = '✅ Databáze byla úspěšně obnovena z: ' . htmlspecialchars(basename($file['name']));
            } catch (PDOException $e) {
                $pdo->rollback();
                $message = '❌ Chyba při obnově databáze: ' . htmlspecialchars($e->getMessage());
            }
        }
    }
}

// Vytvoření zálohy (pouze při GET nebo explicitním požadavku)
if ($_SERVER['REQUEST_METHOD'] === 'GET' || !isset($_POST['restore'])) {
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
        $fileName = 'backup_' . date('Ymd_His') . '.sql';
        $filePath = $backupDir . $fileName;

        if (file_put_contents($filePath, $backupContent) === false) {
            die('❌ Nelze zapsat zálohu do: ' . htmlspecialchars($filePath));
        }

        $fileSize = filesize($filePath);
        $humanSize = round($fileSize / 1024, 2) . ' KB';

        $backupSuccess = [
            'fileName' => $fileName,
            'filePath' => $filePath,
            'humanSize' => $humanSize
        ];
    } catch (PDOException $e) {
        die('❌ Chyba při vytváření zálohy: ' . htmlspecialchars($e->getMessage()));
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>MySQL Záloha & Obnova</title>
    <style>
        :root {
            --bg: #1e1e1e;
            --text: #e0e0e0;
            --accent: #4CAF50;
            --danger: #f44336;
            --info: #2196F3;
            --card-bg: #2d2d2d;
            --border: #444;
        }
        body {
            background-color: var(--bg);
            color: var(--text);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px;
            margin: 0;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        h1, h2 {
            color: var(--accent);
        }
        .card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: var(--accent);
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-right: 10px;
            margin-top: 10px;
        }
        .btn-back {
            background: var(--info);
        }
        .btn-danger {
            background: var(--danger);
        }
        .message {
            padding: 12px;
            margin: 15px 0;
            border-radius: 4px;
        }
        .success { background: #2e7d32; color: white; }
        .error { background: #b71c1c; color: white; }
        input[type="file"] {
            margin: 10px 0;
            color: var(--text);
        }
        label {
            display: block;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🗄️ MySQL Záloha a Obnova</h1>

        <?php if (!empty($message)): ?>
            <div class="message <?= strpos($message, '✅') !== false ? 'success' : 'error' ?>">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <!-- Sekce: Záloha -->
        <?php if (isset($backupSuccess)): ?>
            <div class="card">
                <h2>✅ Záloha úspěšně vytvořena</h2>
                <p><strong>Soubor:</strong> <?= htmlspecialchars($backupSuccess['fileName']) ?></p>
                <p><strong>Velikost:</strong> <?= $backupSuccess['humanSize'] ?></p>
                <p><strong>Cesta:</strong> <?= htmlspecialchars($backupDir) ?></p>
                <a href="/mysql/<?= htmlspecialchars($backupSuccess['fileName']) ?>" download class="btn">🔽 Stáhnout zálohu</a>
                <a href="javascript:history.back()" class="btn btn-back">← Zpět</a>
            </div>
        <?php endif; ?>

        <!-- Sekce: Obnova z dumpu -->
        <div class="card">
            <h2>🔄 Obnovit databázi ze souboru</h2>
            <p>Nahrajte soubor `.sql` pro obnovu celé databáze.</p>
            <form method="POST" enctype="multipart/form-data">
                <label for="sql_file">Vyberte SQL soubor:</label>
                <input type="file" name="sql_file" id="sql_file" accept=".sql" required>
                <br>
                <button type="submit" class="btn btn-danger" onclick="return confirm('Opravdu chcete obnovit celou databázi? Tato akce PŘEPÍŠE aktuální data!');">
                    🔄 Obnovit databázi
                </button>
            </form>
        </div>
    </div>
</body>
</html>