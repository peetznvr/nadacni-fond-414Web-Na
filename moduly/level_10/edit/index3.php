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

// === Vytvoření nového souboru ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_file'])) {
    $name = trim($_POST['create_file']);
    if ($name === '') {
        $error = 'Název souboru nemůže být prázdný.';
    } else {
        if (pathinfo($name, PATHINFO_EXTENSION) !== 'txt') {
            $name .= '.txt';
        }
        $filename = basename($name);
        if (pathinfo($filename, PATHINFO_EXTENSION) !== 'txt') {
            $error = 'Soubor musí mít příponu .txt.';
        } elseif (file_exists($docsDir . $filename)) {
            $error = 'Soubor již existuje.';
        } else {
            touch($docsDir . $filename);
            // Přidej datum a jméno, pokud je požadováno
            $addDate = !empty($_POST['add_date_on_create']);
            $addAuthor = !empty($_POST['add_author_on_create']);
            $prefix = '';
            if ($addDate) {
                $prefix .= '[' . date('Y-m-d H:i') . '] ';
            }
            if ($addAuthor) {
                $jmeno = explode(' ', $_SESSION['jmeno'] ?? 'Anonym')[0];
                $prefix .= "$jmeno: ";
            }
            if ($prefix) {
                file_put_contents($docsDir . $filename, $prefix . "\n");
            }
            header('Location: ?file=' . urlencode($filename));
            exit;
        }
    }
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
            background: #121212;
            color: #e0e0e0;
            font-family: 'Segoe UI', Tahoma, sans-serif;
            padding: 20px;
            line-height: 1.5;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        h2 {
            color: #4EC9B0;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }
        h2 i {
            font-size: 24px;
        }
        select, textarea, button, input[type="checkbox"], input[type="text"] {
            background: #2d2d2d;
            color: #e0e0e0;
            border: 1px solid #444;
            border-radius: 6px;
            padding: 8px;
            font-size: 14px;
        }
        input[type="checkbox"] {
            width: auto;
            height: auto;
            margin: 0 6px 0 0;
            transform: scale(1.2);
        }
        label.checkbox-label {
            display: inline-flex;
            align-items: center;
            margin-right: 15px;
            font-size: 14px;
        }
        .form-row {
            display: flex;
            gap: 10px;
            align-items: center;
            margin-bottom: 15px;
        }
        .form-row label {
            margin-right: 10px;
            white-space: nowrap;
        }
        .form-row select {
            flex: 1;
        }
        .btn-create {
            background: #FFD700;
            color: #000;
            border: none;
            padding: 8px 16px;
            cursor: pointer;
            font-weight: bold;
        }
        .btn-create:hover {
            background: #FFC107;
        }
        .editor-actions {
            margin-top: 10px;
        }
        textarea {
            width: 100%;
            height: 400px;
            font-family: monospace;
            font-size: 14px;
            margin-top: 10px;
            padding: 12px;
            resize: vertical;
            background: #1e1e1e;
            border: 1px solid #3a3a3a;
        }
        .message {
            background: #333;
            color: #ff6b6b;
            padding: 8px 12px;
            border-radius: 4px;
            margin: 10px 0;
            font-size: 14px;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="container">

    <h2><i class="fas fa-file-alt"></i> Jednoduchý TXT editor</h2>

    <?php if (isset($error)): ?>
        <div class="message"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Vyberte soubor + možnosti na jedné řádce -->
    <div class="form-row">
        <label for="file">Vyberte soubor:</label>
        <select name="file" id="file" onchange="this.form.submit()" form="select-form">
            <option value="">– vyberte –</option>
            <?php foreach ($files as $file): ?>
                <option value="<?= htmlspecialchars($file) ?>" <?= ($selectedFile === $file ? 'selected' : '') ?>>
                    <?= htmlspecialchars($file) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label class="checkbox-label">
            <input type="checkbox" name="add_date" form="edit-form"> Přidat datum
        </label>
        <label class="checkbox-label">
            <input type="checkbox" name="add_author" form="edit-form"> Přidat jméno autora
        </label>
    </div>

    <!-- Formulář pro výběr souboru -->
    <form method="GET" id="select-form" style="display:none;"></form>

    <!-- Nový soubor -->
    <div class="form-row" style="margin-top:10px;">
        <input type="text" name="create_file" placeholder="Název nového souboru" form="create-form">
        <label class="checkbox-label">
            <input type="checkbox" name="add_date_on_create" form="create-form"> Datum
        </label>
        <label class="checkbox-label">
            <input type="checkbox" name="add_author_on_create" form="create-form"> Jméno
        </label>
        <button type="submit" class="btn-create" form="create-form" name="create_file">➕ Nový soubor</button>
    </div>
    <form method="POST" id="create-form" style="display:none;"></form>

    <?php if ($selectedFile): ?>
        <form method="POST" id="edit-form">
            <input type="hidden" name="filename" value="<?= htmlspecialchars($selectedFile) ?>">
            <textarea name="content"><?= htmlspecialchars($content) ?></textarea><br>
            <div class="editor-actions">
                <button type="submit">💾 Uložit</button>
            </div>
        </form>
    <?php else: ?>
        <p>Vyberte soubor z roletky nebo vytvořte nový.</p>
    <?php endif; ?>

</div>
</body>
</html>