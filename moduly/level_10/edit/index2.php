<?php
session_start();

// === Kontrola přihlášení ===
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true || ($_SESSION['level'] ?? 0) < 10) {
    header('Location: /moduly/system/login/');
    exit;
}

// === Cesta k docs_man mimo kořen ===
$docsDir = dirname($_SERVER['DOCUMENT_ROOT']) . '/docs_man/';

// === Seznam .txt souborů ===
$files = [];
if (is_dir($docsDir)) {
    foreach (scandir($docsDir) as $file) {
        if ($file !== '.' && $file !== '..' && pathinfo($file, PATHINFO_EXTENSION) === 'txt') {
            $files[] = $file;
        }
    }
    sort($files);
}

// === Načtení obsahu ===
$content = '';
$selectedFile = null;
if (isset($_GET['file']) && in_array($_GET['file'], $files)) {
    $selectedFile = $_GET['file'];
    $content = file_get_contents($docsDir . $selectedFile);
}

// === Uložení ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['filename']) && isset($_POST['content'])) {
    $filename = basename($_POST['filename']);
    if (in_array($filename, $files)) {
        $newContent = $_POST['content'];

        // Pokud jsou zaškrtnuté možnosti, přidej hlavičku
        $addDate = !empty($_POST['add_date']);
        $addAuthor = !empty($_POST['add_author']);

        if ($addDate || $addAuthor) {
            $prefix = '';
            if ($addDate) {
                $prefix .= '[' . date('Y-m-d H:i') . '] ';
            }
            if ($addAuthor) {
                $jmeno = explode(' ', $_SESSION['jmeno'] ?? 'Anonym')[0];
                $prefix .= "$jmeno: ";
            }
            // Přidej prefix na začátek obsahu
            $newContent = $prefix . "\n" . $newContent;
        }

        file_put_contents($docsDir . $filename, $newContent);
        header('Location: ?file=' . urlencode($filename));
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>📝 Jednoduchý TXT editor</title>
    <style>
        body {
            background: #1e1e1e;
            color: #e0e0e0;
            font-family: 'Segoe UI', Tahoma, sans-serif;
            padding: 20px;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        select, textarea, button, input[type="checkbox"] {
            background: #2d2d2d;
            color: #e0e0e0;
            border: 1px solid #444;
            border-radius: 4px;
        }
        input[type="checkbox"] {
            width: auto;
            margin: 0 6px 0 0;
            transform: scale(1.2);
        }
        label.checkbox-label {
            display: inline-flex;
            align-items: center;
            margin-right: 15px;
            font-size: 14px;
        }
        select, button {
            font-size: 14px;
            padding: 8px;
        }
        textarea {
            width: 100%;
            height: 400px;
            font-family: monospace;
            font-size: 14px;
            margin-top: 10px;
            padding: 10px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .options-group {
            margin: 12px 0;
            display: flex;
            gap: 20px;
        }
        button {
            background: #4CAF50;
            cursor: pointer;
            border: none;
        }
        button:hover {
            background: #45a049;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>📝 Jednoduchý TXT editor</h2>

    <form method="GET">
        <div class="form-group">
            <label for="file">Vyberte soubor:</label><br>
            <select name="file" id="file" onchange="this.form.submit()">
                <option value="">– vyberte –</option>
                <?php foreach ($files as $file): ?>
                    <option value="<?= htmlspecialchars($file) ?>" <?= ($selectedFile === $file ? 'selected' : '') ?>>
                        <?= htmlspecialchars($file) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>

    <?php if ($selectedFile): ?>
        <div class="options-group">
            <label class="checkbox-label">
                <input type="checkbox" name="add_date" form="edit-form"> Přidat datum
            </label>
            <label class="checkbox-label">
                <input type="checkbox" name="add_author" form="edit-form"> Přidat jméno autora
            </label>
        </div>

        <form method="POST" id="edit-form">
            <input type="hidden" name="filename" value="<?= htmlspecialchars($selectedFile) ?>">
            <textarea name="content"><?= htmlspecialchars($content) ?></textarea><br>
            <button type="submit">💾 Uložit</button>
        </form>
    <?php else: ?>
        <p>Vyberte soubor z roletky.</p>
    <?php endif; ?>
</div>
</body>
</html>