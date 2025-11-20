<?php
session_start();

// === Kontrola přihlášení a oprávnění ===
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true || ($_SESSION['level'] ?? 0) < 10) {
    header('Location: /moduly/system/login/');
    exit;
}

// === Cesta k adresáři s TXT soubory (mimo webový kořen pro bezpečnost) ===
$docsDir = dirname($_SERVER['DOCUMENT_ROOT']) . '/docs_man/';

// === Načtení seznamu .txt souborů ===
$files = [];
if (is_dir($docsDir)) {
    foreach (scandir($docsDir) as $file) {
        if ($file !== '.' && $file !== '..' && pathinfo($file, PATHINFO_EXTENSION) === 'txt') {
            $files[] = $file;
        }
    }
    sort($files);
}

// === Načtení obsahu vybraného souboru ===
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

// === Uložení obsahu do existujícího souboru ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['filename']) && isset($_POST['content'])) {
    $filename = basename($_POST['filename']);
    if (in_array($filename, $files)) {
        $newContent = $_POST['content'];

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
            $newContent = $prefix . "\n" . $newContent;
        }

        file_put_contents($docsDir . $filename, $newContent);
        header('Location: ?file=' . urlencode($filename));
        exit;
    }
}

// === SMAZÁNÍ SOUBORU – opraveno a odděleno ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_file'])) {
    $filename = basename($_POST['delete_file']);
    // Znovu načteme seznam souborů pro aktuální kontrolu (pro jistotu)
    $currentFiles = [];
    if (is_dir($docsDir)) {
        foreach (scandir($docsDir) as $f) {
            if ($f !== '.' && $f !== '..' && pathinfo($f, PATHINFO_EXTENSION) === 'txt') {
                $currentFiles[] = $f;
            }
        }
    }
    if (in_array($filename, $currentFiles)) {
        unlink($docsDir . $filename);
    }
    // Přesměrujeme zpět na hlavní stránku BEZ vybraného souboru
    header('Location: .');
    exit;
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>📝 Jednoduchý TXT editor</title>
    <!-- Odkaz na EXTERNÍ CSS soubor -->
    <link rel="stylesheet" href="editor.css">
    <!-- Font Awesome pro ikony -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="container">

    <h2><i class="fas fa-file-alt"></i> Jednoduchý TXT editor</h2>

    <?php if (isset($error)): ?>
        <div class="message"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <!-- Výběr existujícího souboru -->
    <div class="form-row">
        <label for="file">Vyberte soubor:</label>
        <select name="file" id="file" onchange="this.form.submit()" form="select-form">
            <option value="">– vyberte –</option>
            <?php foreach ($files as $file): ?>
                <option value="<?= htmlspecialchars($file, ENT_QUOTES, 'UTF-8') ?>" <?= ($selectedFile === $file ? 'selected' : '') ?>>
                    <?= htmlspecialchars($file, ENT_QUOTES, 'UTF-8') ?>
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

    <!-- Skrytý formulář pro výběr souboru -->
    <form method="GET" id="select-form" style="display:none;"></form>

    <!-- Vytvoření nového souboru -->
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

    <!-- Zobrazení editoru nebo výzvy -->
    <?php if ($selectedFile): ?>
        <!-- Formulář pro ULOŽENÍ -->
        <form method="POST" id="edit-form">
            <input type="hidden" name="filename" value="<?= htmlspecialchars($selectedFile, ENT_QUOTES, 'UTF-8') ?>">
            <textarea name="content"><?= htmlspecialchars($content, ENT_QUOTES, 'UTF-8') ?></textarea>
            <div class="editor-actions">
                <button type="submit">💾 Uložit</button>
            </div>
        </form>

        <!-- Samostatný formulář pro SMAZÁNÍ (důležité!) -->
        <form method="POST" style="margin-top: 12px;"
              onsubmit="return confirm('Opravdu chcete trvale smazat soubor „<?= addslashes(htmlspecialchars($selectedFile, ENT_QUOTES, 'UTF-8')) ?>“?');">
            <input type="hidden" name="delete_file" value="<?= htmlspecialchars($selectedFile, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="btn-delete">🗑️ Smazat soubor</button>
        </form>
    <?php else: ?>
        <p>Vyberte soubor z roletky nebo vytvořte nový.</p>
    <?php endif; ?>

</div>
</body>
</html>