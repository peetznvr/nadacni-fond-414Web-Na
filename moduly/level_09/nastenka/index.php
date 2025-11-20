<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// === PŘIHLÁŠENÍ (pro tebe jako admina) ===
$current_user = ['level' => 10, 'name' => 'Petr'];

if (!isset($current_user) || ($current_user['level'] ?? 0) < 9) {
    die("<p style='color:red;background:#121212;padding:20px;'>⛔ Přístup odepřen</p>");
}

$file = dirname($_SERVER['DOCUMENT_ROOT']) . '/docs_man/nastenka.txt';

// === ULOŽENÍ NOVÉHO OBSAHU ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['content'])) {
    $new_content = $_POST['content'];
    if (!is_dir(dirname($file))) mkdir(dirname($file), 0777, true);
    file_put_contents($file, $new_content);
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// === NAČTENÍ OBSAHU ===
$content = file_exists($file) ? file_get_contents($file) : "Nástěnka je prázdná.";

?><!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Nástěnka – Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body {
            background: #121212;
            color: #e0e0e0;
            font-family: system-ui, -apple-system, sans-serif;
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
        textarea {
            width: 100%;
            height: 300px;
            background: #1e1e1e;
            color: #e0e0e0;
            border: 1px solid #333;
            border-radius: 6px;
            padding: 12px;
            font-family: monospace;
            font-size: 0.95em;
            resize: vertical;
        }
        button {
            background: #03dac6;
            color: #000;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
        }
        button:hover {
            background: #00b3a3;
        }
        .file-path {
            color: #888;
            font-size: 0.85em;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📢 Nástěnka – Editace</h1>
        <div class="file-path">📁 Soubor: <?= htmlspecialchars($file) ?></div>

        <form method="POST">
            <textarea name="content" spellcheck="false"><?= htmlspecialchars($content, ENT_QUOTES, 'UTF-8') ?></textarea><br>
            <button type="submit">💾 Uložit nástěnku</button>
        </form>

        <p style="margin-top:20px; font-size:0.85em; color:#888;">
            💡 Formát: Můžeš psát cokoli — text, seznamy, poznámky... Vše se uloží přesně tak, jak napíšeš.
        </p>
    </div>
</body>
</html>