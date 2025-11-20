<?php
session_start();

// === DEBUG TESTY – VYPISUJE SE VŽDY ===
$debugOutput = [];

// 1. Session test
$auth = $_SESSION['auth'] ?? null;
$level = $_SESSION['level'] ?? null;
$isAuth = ($auth === true);
$isAdmin = ($isAuth && $level >= 10);

$debugOutput[] = [
    'name' => 'Session: auth',
    'value' => var_export($auth, true),
    'ok' => $isAuth,
    'message' => $isAuth ? '✅ Uživatel je přihlášen.' : '❌ Není přihlášen nebo auth není true.'
];

$debugOutput[] = [
    'name' => 'Session: level',
    'value' => var_export($level, true),
    'ok' => $isAdmin,
    'message' => $isAdmin ? '✅ Uživatel má admin práva (level >= 10).' : '❌ Nedostatečná práva (level < 10 nebo nenastaven).'
];

// 2. Cesta k configu
$configPath = $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';
$configExists = file_exists($configPath);
$debugOutput[] = [
    'name' => 'Config soubor',
    'value' => $configPath,
    'ok' => $configExists,
    'message' => $configExists ? '✅ config.php nalezen.' : '❌ config.php neexistuje!'
];

// 3. Složka /mysql/
$backupDir = $_SERVER['DOCUMENT_ROOT'] . '/mysql/';
$dirExists = is_dir($backupDir);
$isWritable = $dirExists ? is_writable($backupDir) : false;

$debugOutput[] = [
    'name' => 'Složka /mysql/',
    'value' => $backupDir,
    'ok' => $dirExists,
    'message' => $dirExists ? '✅ Složka existuje.' : '❌ Složka /mysql/ neexistuje – vytvoř ji!'
];

$debugOutput[] = [
    'name' => 'Práva zápisu',
    'value' => $isWritable ? 'zapisovatelná' : 'není zapisovatelná',
    'ok' => $isWritable,
    'message' => $isWritable ? '✅ Složka je zapisovatelná.' : '❌ Složka není zapisovatelná – spusť: chmod 777 ' . $backupDir
];

// Načteme config, pokud existuje
$pdo = null;
if ($configExists) {
    try {
        require $configPath;
        if (isset($pdo) && $pdo instanceof PDO) {
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->query("SELECT 1");
            $dbOk = true;
            $dbMsg = '✅ Připojení k databázi úspěšné.';
        } else {
            $dbOk = false;
            $dbMsg = '❌ Proměnná $pdo není instance PDO.';
        }
    } catch (Exception $e) {
        $dbOk = false;
        $dbMsg = '❌ Chyba při připojení: ' . $e->getMessage();
    }
} else {
    $dbOk = false;
    $dbMsg = '❌ Nelze načíst config – databáze nedostupná.';
}

$debugOutput[] = [
    'name' => 'Databáze (PDO)',
    'value' => $dbOk ? 'připojeno' : 'chyba',
    'ok' => $dbOk,
    'message' => $dbMsg
];

// === KONTROLA OPRÁVNĚNÍ – AŽ TEĎ ===
if (!$isAdmin) {
    echo "<pre style='background:#222; color:#fff; padding:15px; font-family:monospace;'>";
    echo "<h2 style='color:#ff6b6b;'>🚫 Neoprávněný přístup – DEBUG INFO:</h2>\n\n";
    foreach ($debugOutput as $item) {
        echo ($item['ok'] ? "✅ " : "❌ ") . $item['name'] . ": " . $item['message'] . "\n";
    }
    echo "\n💡 TIP: Přihlaš se jako admin (level >= 10) a ujisti se, že session funguje.\n";
    echo "</pre>";
    exit;
}

if (!$configExists || !$dirExists || !$isWritable || !$dbOk) {
    echo "<pre style='background:#222; color:#ff6b6b; padding:15px; font-family:monospace;'>";
    echo "❌ Nelze pokračovat – oprav chyby níže:\n\n";
    foreach ($debugOutput as $item) {
        echo ($item['ok'] ? "✅ " : "❌ ") . $item['name'] . ": " . $item['message'] . "\n";
    }
    echo "</pre>";
    exit;
}

// === FUNKCE PRO GENEROVÁNÍ SQL ZÁLOHY ===
function generateSqlBackup($pdo) {
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    if (empty($tables)) {
        throw new Exception('Žádné tabulky k zálohování.');
    }

    $sql = "/* Záloha databáze - " . date('Y-m-d H:i:s') . " */\n";
    $sql .= "/* Vygenerováno skriptem admin_zal_mysql.php */\n\n";

    foreach ($tables as $table) {
        $createTable = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
        if (!$createTable) continue;
        $sql .= "\n--\n-- Struktura tabulky `$table`\n--\n";
        $sql .= $createTable[1] . ";\n\n";

        $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($rows)) {
            $sql .= "--\n-- Data pro tabulku `$table`\n--\n";
            $columns = array_keys($rows[0]);
            $columnList = '`' . implode('`, `', $columns) . '`';

            foreach ($rows as $row) {
                $values = array_map(function($val) {
                    return $val === null ? 'NULL' : "'" . addslashes($val) . "'";
                }, $row);
                $sql .= "INSERT INTO `$table` ($columnList) VALUES (" . implode(', ', $values) . ");\n";
            }
            $sql .= "\n";
        }
    }
    return $sql;
}

// === FUNKCE PRO SPUŠTĚNÍ SQL DUMPU ===
function executeSqlDump($pdo, $sqlContent) {
    $pdo->beginTransaction();
    try {
        $commands = preg_split('/;(?=\s*(?:--|#|\/\*|$))/m', $sqlContent, -1, PREG_SPLIT_NO_EMPTY);
        foreach ($commands as $command) {
            $command = trim($command);
            if ($command === '' || preg_match('/^\s*(--|#|\/\*|--\s)/', $command)) {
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

// === AKCE: STÁHNOUT ZÁLOHU PŘÍMO DO ZAŘÍZENÍ ===
if (isset($_GET['action']) && $_GET['action'] === 'download_backup') {
    try {
        $sqlContent = generateSqlBackup($pdo);
        $filename = 'backup_' . date('Ymd_His') . '.sql';

        // Nastavíme hlavičky pro stažení souboru
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($sqlContent));
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo $sqlContent;
        exit;
    } catch (Exception $e) {
        $message = '❌ Chyba při generování zálohy pro stažení: ' . htmlspecialchars($e->getMessage());
    }
}

// === AKCE: VYTVOŘIT ZÁLOHU NA WEBU (ULOŽIT DO /mysql/) ===
$message = '';
$backupSuccess = null;
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['restore_file']) && !isset($_GET['action'])) {
    try {
        $sqlContent = generateSqlBackup($pdo);
        $fileName = 'backup_' . date('Ymd_His') . '.sql';
        $filePath = $backupDir . $fileName;

        if (file_put_contents($filePath, $sqlContent) === false) {
            throw new Exception('Nelze zapsat zálohu do: ' . $filePath);
        }

        $fileSize = filesize($filePath);
        $humanSize = $fileSize < 1024 ? $fileSize . ' B' : round($fileSize / 1024, 2) . ' KB';
        $backupSuccess = compact('fileName', 'filePath', 'humanSize');

        $debugOutput[] = [
            'name' => 'Záloha na webu',
            'value' => $fileName,
            'ok' => true,
            'message' => '✅ Záloha úspěšně uložena do /mysql/.'
        ];
    } catch (Exception $e) {
        $message = '❌ Chyba při vytváření zálohy: ' . htmlspecialchars($e->getMessage());
    }
}

// === OBNOVA ZE SOUBORU NA SERVERU ===
if (isset($_GET['restore_file'])) {
    $filename = basename($_GET['restore_file']);
    $filePath = $backupDir . $filename;

    if (!file_exists($filePath)) {
        $message = '❌ Soubor neexistuje.';
    } elseif (!preg_match('/^backup_\d{8}_\d{6}\.sql$/i', $filename)) {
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
        $message = '❌ Chyba při nahrávání souboru: ' . $file['error'];
    } elseif (!str_ends_with(strtolower($file['name']), '.sql')) {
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

// === SEZNAM EXISTUJÍCÍCH ZÁLOH ===
$backupFiles = [];
if ($handle = opendir($backupDir)) {
    while (false !== ($entry = readdir($handle))) {
        if ($entry !== '.' && $entry !== '..' && str_ends_with(strtolower($entry), '.sql')) {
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

// Pomocná funkce (pro PHP < 8.0)
if (!function_exists('str_ends_with')) {
    function str_ends_with($haystack, $needle) {
        $length = strlen($needle);
        if ($length === 0) return true;
        return (substr($haystack, -$length) === $needle);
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
            padding: 12px 18px;
            background: var(--accent);
            color: white;
            text-decoration: none;
            border-radius: 6px;
            margin: 6px 6px 6px 0;
            font-weight: bold;
            border: none;
            cursor: pointer;
            transition: opacity 0.2s;
            font-size: 1em;
        }
        .btn:hover { opacity: 0.9; }
        .btn-back { background: var(--info); }
        .btn-danger { background: var(--danger); }
        .btn-warning { background: var(--warning); color: #000; }
        .btn-primary { background: var(--accent); }
        .btn-secondary { background: #6c757d; }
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
        .debug-panel {
            background: #1a1a1a;
            border: 1px solid #444;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            font-family: monospace;
            font-size: 0.95em;
        }
        .debug-line {
            margin: 4px 0;
        }
        .debug-ok { color: #4CAF50; }
        .debug-fail { color: #f44336; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🗄️ MySQL Záloha a Obnova</h1>

        <!-- VIDITELNÝ DEBUG PANEL -->
        <div class="debug-panel">
            <strong>🔍 Debug testy (vždy aktivní):</strong>
            <?php foreach ($debugOutput as $item): ?>
                <div class="debug-line">
                    <span class="<?= $item['ok'] ? 'debug-ok' : 'debug-fail' ?>">
                        <?= $item['ok'] ? '✅' : '❌' ?>
                    </span>
                    <strong><?= htmlspecialchars($item['name']) ?>:</strong>
                    <?= htmlspecialchars($item['message']) ?>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message <?= strpos($message, '✅') !== false ? 'success' : 'error' ?>">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($backupSuccess): ?>
            <div class="card">
                <h2>✅ Záloha úspěšně vytvořena na webu</h2>
                <p><strong>Soubor:</strong> <span class="file-name"><?= htmlspecialchars($backupSuccess['fileName']) ?></span></p>
                <p><strong>Velikost:</strong> <?= $backupSuccess['humanSize'] ?></p>
                <a href="/mysql/<?= urlencode($backupSuccess['fileName']) ?>" download class="btn">🔽 Stáhnout</a>
                <a href="javascript:history.back()" class="btn btn-back">← Zpět</a>
            </div>
        <?php endif; ?>

        <!-- NOVÉ TLAČÍTKA -->
        <div class="card">
            <h2>💾 Vytvořit zálohu</h2>
            <p>Zvol, kam chceš zálohu uložit:</p>
            <a href="?"
               class="btn btn-primary"
               onclick="return confirm('Vytvořit zálohu a uložit ji na web do složky /mysql/?');">
                🌐 Uložit na web (/mysql/)
            </a>
            <a href="?action=download_backup"
               class="btn btn-secondary"
               onclick="return confirm('Stáhnout aktuální zálohu přímo do tvého zařízení?');">
                💾 Stáhnout do zařízení
            </a>
        </div>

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