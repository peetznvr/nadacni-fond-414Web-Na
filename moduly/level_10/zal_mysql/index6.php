<?php
session_start();

// Ochrana — jen pro adminy (level >= 10)
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true || ($_SESSION['level'] ?? 0) < 10) {
    die('⚠️ Neoprávněný přístup.');
}

require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

$backupDir = $_SERVER['DOCUMENT_ROOT'] . '/mysql/';
if (!is_dir($backupDir)) {
    die('❌ Složka /mysql/ neexistuje. Vytvoř ji ručně.');
}
if (!is_writable($backupDir)) {
    die('❌ Složka /mysql/ není zapisovatelná. Nastav práva (chmod 777).');
}

$message = '';

// Pomocná funkce pro kontrolu přípony
function endsWith($haystack, $needle) {
    $length = strlen($needle);
    if ($length === 0) return true;
    return (substr($haystack, -$length) === $needle);
}

// Funkce pro spuštění SQL dumpu
function executeSqlDump($pdo, $sqlContent) {
    $pdo->beginTransaction();
    try {
        $commands = preg_split('/;(?=\s*(?:--|#|\/\*|$))/m', $sqlContent, -1);
        foreach ($commands as $command) {
            $command = trim($command);
            if ($command === '' || preg_match('/^\s*(--|#|\/\*)/', $command)) {
                continue;
            }
            $pdo->exec($command);
        }
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollback();
        throw $e;
    }
}

// === OBNOVA ZE SOUBORU NA SERVERU ===
if (isset($_GET['restore_file'])) {
    $filename = basename($_GET['restore_file']);
    $filePath = $backupDir . $filename;

    if (!file_exists($filePath)) {
        $message = '❌ Soubor neexistuje.';
    } elseif (!preg_match('/^(backup_|structure_|auto_structure_)\d{8}_\d{6}\.sql$/i', $filename)) {
        $message = '❌ Neplatný název souboru (bezpečnostní kontrola).';
    } else {
        try {
            $sqlContent = file_get_contents($filePath);
            if ($sqlContent === false) {
                throw new Exception('Nelze načíst soubor.');
            }
            executeSqlDump($pdo, $sqlContent);
            $message = '✅ Databáze byla úspěšně obnovena ze souboru: ' . htmlspecialchars($filename);
        } catch (Exception $e) {
            $message = '❌ Chyba při obnově: ' . htmlspecialchars($e->getMessage());
        }
    }
}

// === OBNOVA Z UPLOADU ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['sql_file'])) {
    $file = $_FILES['sql_file'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $message = '❌ Chyba při nahrávání souboru.';
    } elseif (!endsWith(strtolower($file['name']), '.sql')) {
        $message = '❌ Povoleny jsou pouze soubory s příponou .sql';
    } else {
        $sqlContent = file_get_contents($file['tmp_name']);
        if ($sqlContent === false) {
            $message = '❌ Nelze přečíst obsah souboru.';
        } else {
            try {
                executeSqlDump($pdo, $sqlContent);
                $message = '✅ Databáze byla úspěšně obnovena z uploadovaného souboru.';
            } catch (Exception $e) {
                $message = '❌ Chyba při obnově: ' . htmlspecialchars($e->getMessage());
            }
        }
    }
}

// === FUNKCE PRO ZÁLOHU STRUKTURY BEZ DAT ===
function createStructureBackup($pdo, $backupDir) {
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $backupContent = "/* Záloha STRUKTURY databáze - " . date('Y-m-d H:i:s') . " */\n";
    $backupContent .= "/* Vygenerováno skriptem admin_zal_mysql.php */\n\n";

    foreach ($tables as $table) {
        $createTable = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
        $backupContent .= "\n--\n-- Struktura tabulky `$table`\n--\n";
        $backupContent .= $createTable[1] . ";\n\n";
    }

    $fileName = 'structure_' . date('Ymd_His') . '.sql';
    $filePath = $backupDir . $fileName;
    if (file_put_contents($filePath, $backupContent) === false) {
        throw new Exception('Nelze zapsat zálohu struktury.');
    }

    return [
        'fileName' => $fileName,
        'filePath' => $filePath,
        'humanSize' => round(filesize($filePath) / 1024, 2) . ' KB'
    ];
}

// === VYTVOŘENÍ PLNÉ ZÁLOHY ===
$backupSuccess = null;
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['restore_file']) && !isset($_GET['backup'])) {
    try {
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        $backupContent = "/* Záloha databáze - " . date('Y-m-d H:i:s') . " */\n";
        $backupContent .= "/* Vygenerováno skriptem admin_zal_mysql.php */\n\n";

        foreach ($tables as $table) {
            $createTable = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
            $backupContent .= "\n--\n-- Struktura tabulky `$table`\n--\n";
            $backupContent .= $createTable[1] . ";\n\n";

            $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                $backupContent .= "--\n-- Data pro tabulku `$table`\n--\n";
                $columns = array_keys($rows[0]);
                $columnList = '`' . implode('`, `', $columns) . '`';

                foreach ($rows as $row) {
                    $values = array_map(function($val) {
                        return $val === null ? 'NULL' : "'" . addslashes($val) . "'";
                    }, $row);
                    $backupContent .= "INSERT INTO `$table` ($columnList) VALUES (" . implode(', ', $values) . ");\n";
                }
                $backupContent .= "\n";
            }
        }

        $fileName = 'backup_' . date('Ymd_His') . '.sql';
        $filePath = $backupDir . $fileName;
        if (file_put_contents($filePath, $backupContent) === false) {
            die('❌ Nelze zapsat zálohu do: ' . htmlspecialchars($filePath));
        }

        $fileSize = filesize($filePath);
        $humanSize = round($fileSize / 1024, 2) . ' KB';
        $backupSuccess = compact('fileName', 'filePath', 'humanSize');
    } catch (PDOException $e) {
        die('❌ Chyba při vytváření zálohy: ' . htmlspecialchars($e->getMessage()));
    }
}

// === VYTVOŘENÍ ZÁLOHY STRUKTURY (BEZ DAT) ===
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['backup']) && $_GET['backup'] === 'structure') {
    try {
        $backupSuccess = createStructureBackup($pdo, $backupDir);
    } catch (Exception $e) {
        die('❌ Chyba při vytváření zálohy struktury: ' . htmlspecialchars($e->getMessage()));
    }
}

// === SEZNAM EXISTUJÍCÍCH ZÁLOH ===
$backupFiles = [];
if ($handle = opendir($backupDir)) {
    while (false !== ($entry = readdir($handle))) {
        if ($entry !== '.' && $entry !== '..' && endsWith(strtolower($entry), '.sql')) {
            $path = $backupDir . $entry;
            $backupFiles[] = [
                'name' => $entry,
                'size' => filesize($path),
                'time' => filemtime($path)
            ];
        }
    }
    closedir($handle);
    usort($backupFiles, function($a, $b) {
        return $b['time'] - $a['time'];
    });
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>MySQL Záloha & Obnova</title>
    <style>
        :root {
            --bg: #121212;
            --text: #e0e0e0;
            --accent: #4CAF50;
            --danger: #f44336;
            --info: #2196F3;
            --warning: #FF9800;
            --card-bg: #1e1e1e;
            --border: #333;
            --hover: #2a2a2a;
        }
        * { box-sizing: border-box; }
        body {
            background-color: var(--bg);
            color: var(--text);
            font-family: 'Segoe UI', system-ui, sans-serif;
            padding: 20px;
            margin: 0;
            line-height: 1.6;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        h1, h2 {
            color: var(--accent);
            margin-top: 0;
        }
        .card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            transition: background 0.2s;
        }
        .card:hover {
            background: var(--hover);
        }
        .btn {
            display: inline-block;
            padding: 10px 16px;
            background: var(--accent);
            color: white;
            text-decoration: none;
            border-radius: 6px;
            margin: 4px 4px 4px 0;
            font-weight: bold;
            border: none;
            cursor: pointer;
            transition: opacity 0.2s;
        }
        .btn:hover { opacity: 0.9; }
        .btn-back { background: var(--info); }
        .btn-danger { background: var(--danger); }
        .btn-warning { background: var(--warning); color: #000; }
        .message {
            padding: 14px;
            margin: 15px 0;
            border-radius: 6px;
            font-weight: bold;
        }
        .success { background: #2e7d32; color: white; }
        .error { background: #b71c1c; color: white; }
        input[type="file"] {
            margin: 10px 0;
            color: var(--text);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }
        th {
            color: var(--accent);
        }
        .file-name {
            font-family: monospace;
            word-break: break-all;
        }
        .size {
            color: #aaa;
            font-size: 0.9em;
        }
        @media (max-width: 600px) {
            .actions { white-space: nowrap; }
            .btn { margin: 2px; padding: 8px 12px; font-size: 0.9em; }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🗄️ MySQL Záloha a Obnova</h1>

        <?php if (!empty($message)): ?>
            <div class="message <?= strpos($message, '✅') !== false ? 'success' : 'error' ?>">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($backupSuccess): ?>
            <div class="card">
                <h2>✅ Záloha úspěšně vytvořena</h2>
                <p><strong>Soubor:</strong> <span class="file-name"><?= htmlspecialchars($backupSuccess['fileName']) ?></span></p>
                <p><strong>Velikost:</strong> <?= $backupSuccess['humanSize'] ?></p>
                <a href="/mysql/<?= urlencode($backupSuccess['fileName']) ?>" download class="btn">🔽 Stáhnout</a>
                <a href="javascript:history.back()" class="btn btn-back">← Zpět</a>
            </div>
        <?php endif; ?>

        <div class="card">
            <h2>📤 Obnovit z uploadovaného souboru</h2>
            <form method="POST" enctype="multipart/form-data">
                <label for="sql_file">Vyberte SQL soubor (.sql):</label>
                <input type="file" name="sql_file" id="sql_file" accept=".sql" required>
                <br>
                <button type="submit" class="btn btn-danger"
                    onclick="return confirm('Opravdu chcete OBNOVIT celou databázi? Všechna aktuální data budou PŘEPISÁNA!');">
                    🔄 Obnovit z uploadu
                </button>
            </form>
        </div>

        <div class="card">
            <h2>🏗️ Záloha struktury (bez dat)</h2>
            <p>Tato záloha obsahuje pouze definice tabulek, bez žádných dat.</p>
            <a href="?backup=structure" class="btn btn-warning">💾 Zálohovat strukturu</a>
        </div>

        <div class="card">
            <h2>📁 Existující zálohy (<?= count($backupFiles) ?>)</h2>
            <?php if (empty($backupFiles)): ?>
                <p>Žádné zálohy nebyly nalezeny ve složce <code>/mysql/</code>.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Název souboru</th>
                            <th>Velikost</th>
                            <th>Datum</th>
                            <th>Akce</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($backupFiles as $file): 
                            $humanSize = $file['size'] < 1024 
                                ? $file['size'] . ' B' 
                                : round($file['size'] / 1024, 2) . ' KB';
                            $date = date('d.m.Y H:i', $file['time']);
                        ?>
                        <tr>
                            <td class="file-name"><?= htmlspecialchars($file['name']) ?></td>
                            <td class="size"><?= $humanSize ?></td>
                            <td><?= $date ?></td>
                            <td class="actions">
                                <a href="/mysql/<?= urlencode($file['name']) ?>" download class="btn">🔽 Stáhnout</a>
                                <a href="?restore_file=<?= urlencode($file['name']) ?>"
                                   class="btn btn-warning"
                                   onclick="return confirm('Opravdu obnovit DB ze souboru:\n<?= addslashes($file['name']) ?>\n\nTato akce PŘEPÍŠE aktuální data!');">
                                    🔄 Obnovit
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

    </div>
</body>
</html>