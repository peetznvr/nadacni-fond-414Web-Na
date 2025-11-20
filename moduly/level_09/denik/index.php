<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// === PŘIHLÁŠENÍ ===
$current_user = ['level' => 10, 'name' => 'Petr'];
if (!isset($current_user) || ($current_user['level'] ?? 0) < 9) {
    die("<p style='color:red;background:#121212;padding:20px;'>⛔ Přístup odepřen</p>");
}

$file = dirname($_SERVER['DOCUMENT_ROOT']) . '/docs_man/denik.txt';

// === PŘIDÁNÍ NOVÉHO ZÁZNAMU ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['entry'])) {
    $entry = trim($_POST['entry']);
    if ($entry !== '') {
        $timestamp = date('Y-m-d H:i');
        $new_line = "[{$timestamp}] {$entry}\n";
        file_put_contents($file, $new_line, FILE_APPEND | LOCK_EX);
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// === NAČTENÍ CELÉHO DENÍKU ===
$content = file_exists($file) ? file_get_contents($file) : '';

?><!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Deník – Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body {
            background: #121212;
            color: #e0e0e0;
            font-family: system-ui, sans-serif;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        h1 {
            color: #bb86fc;
            margin-bottom: 20px;
        }
        .log-area {
            background: #1a1a1a;
            border-radius: 6px;
            padding: 15px;
            max-height: 350px;
            overflow-y: auto;
            font-family: monospace;
            white-space: pre-wrap;
            line-height: 1.4;
            margin-bottom: 20px;
        }
        .log-entry {
            margin-bottom: 8px;
            padding: 6px 8px;
            background: #222;
            border-radius: 4px;
        }
        .input-area {
            background: #1a1a1a;
            padding: 15px;
            border-radius: 6px;
        }
        textarea {
            width: 100%;
            height: 80px;
            background: #1e1e1e;
            color: #e0e0e0;
            border: 1px solid #333;
            border-radius: 4px;
            padding: 10px;
            font-family: monospace;
            resize: vertical;
        }
        button {
            background: #03dac6;
            color: #000;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
        }
        button:hover {
            background: #00b3a3;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📒 Deník systému – Záznamy</h1>

        <!-- ZOBRAZENÍ DENÍKU -->
        <div class="log-area">
            <?php if (!empty(trim($content))): ?>
                <?php
                $lines = array_reverse(explode("\n", rtrim($content, "\n")));
                foreach ($lines as $line):
                    if (empty($line)) continue;
                ?>
                    <div class="log-entry"><?= htmlspecialchars($line, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endforeach; ?>
            <?php else: ?>
                <em>Deník je prázdný.</em>
            <?php endif; ?>
        </div>

        <!-- FORMULÁŘ PRO NOVÝ ZÁZNAM -->
        <div class="input-area">
            <h4>➕ Přidat nový záznam</h4>
            <form method="POST">
                <textarea name="entry" placeholder="Napiš, co se stalo..."></textarea><br>
                <button type="submit">📨 Odeslat záznam</button>
            </form>
        </div>

        <p style="margin-top:15px; font-size:0.85em; color:#888;">
            💡 Každý záznam se automaticky uloží s datumem a časem (např. [2025-11-06 14:30]).
        </p>
    </div>
</body>
</html>