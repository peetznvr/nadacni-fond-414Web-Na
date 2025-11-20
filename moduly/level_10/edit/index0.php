<?php
// === LADĚNÍ – ODKOMENTUJ PRO KONTROLU CEST ===
/*
echo "<pre style='background:#000;color:#0f0;padding:15px;font-family:monospace;'>";
echo "Aktuální soubor: " . __FILE__ . "\n";
echo "Cesta k této složce: " . __DIR__ . "\n";
$testPath = __DIR__ . '/../../../config/config.php';
echo "Cílová cesta: " . $testPath . "\n";
echo "Realpath: " . (realpath($testPath) ?: 'NELZE NAJÍT') . "\n";
echo "Existuje? " . (file_exists($testPath) ? 'ANO' : 'NE') . "\n";
echo "</pre>";
// exit;
*/

session_start();

// === Načtení konfigurace ===
$configPath = realpath(__DIR__ . '/../../../config/config.php');
if (!$configPath || !file_exists($configPath)) {
    http_response_code(500);
    die('❌ Chyba: Konfigurační soubor nebyl nalezen.');
}
require_once $configPath;

// === Kontrola přihlášení a úrovně ===
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true || !isset($_SESSION['level']) || $_SESSION['level'] != 10) {
    header('Location: /moduly/system/login/');
    exit;
}

// === Pomocné funkce ===
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

// === Nastavení ===
$baseDir = defined('DOCS_MAN_PATH') ? DOCS_MAN_PATH : dirname($_SERVER['DOCUMENT_ROOT']) . '/docs_man/';
$allowedExtension = 'txt';

// === Akce ===
$message = '';
$filename = isset($_GET['file']) ? basename($_GET['file']) : null;

// --- Vytvoření ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create'])) {
    $name = trim($_POST['create']);
    if ($name === '') {
        $message = '❌ Název nesmí být prázdný.';
    } else {
        if (pathinfo($name, PATHINFO_EXTENSION) !== $allowedExtension) {
            $name .= '.' . $allowedExtension;
        }
        $file = basename($name);
        if (pathinfo($file, PATHINFO_EXTENSION) !== $allowedExtension) {
            $message = '❌ Pouze .txt soubory.';
        } elseif (file_exists($baseDir . $file)) {
            $message = '❌ Soubor již existuje.';
        } else {
            touch($baseDir . $file);
            redirect('?file=' . urlencode($file));
        }
    }
}

// --- Přejmenování ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rename_old']) && isset($_POST['rename_new'])) {
    $oldName = basename($_POST['rename_old']);
    $newNameRaw = trim($_POST['rename_new']);
    if ($newNameRaw === '') {
        $message = '❌ Nový název nesmí být prázdný.';
    } else {
        if (pathinfo($newNameRaw, PATHINFO_EXTENSION) !== $allowedExtension) {
            $newNameRaw .= '.' . $allowedExtension;
        }
        $newName = basename($newNameRaw);
        if (pathinfo($newName, PATHINFO_EXTENSION) !== $allowedExtension) {
            $message = '❌ Pouze .txt soubory.';
        } elseif ($oldName === $newName) {
            $message = 'ℹ️ Název se nezměnil.';
        } elseif (!file_exists($baseDir . $oldName)) {
            $message = '❌ Původní soubor neexistuje.';
        } elseif (file_exists($baseDir . $newName)) {
            $message = '❌ Cílový soubor již existuje.';
        } else {
            if (rename($baseDir . $oldName, $baseDir . $newName)) {
                $message = '🔁 Soubor přejmenován na ' . htmlspecialchars($newName);
                redirect('?file=' . urlencode($newName));
            } else {
                $message = '❌ Nelze přejmenovat soubor (oprávnění?).';
            }
        }
    }
}

// --- Mazání ---
if (isset($_GET['action']) && $_GET['action'] === 'delete' && $filename) {
    $filepath = $baseDir . $filename;
    if (pathinfo($filename, PATHINFO_EXTENSION) === $allowedExtension && file_exists($filepath)) {
        unlink($filepath);
        $message = '🗑️ Soubor smazán.';
        redirect('');
    } else {
        $message = '❌ Neplatný soubor.';
    }
}

// --- Uložení ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save']) && $filename) {
    $filepath = $baseDir . $filename;
    if (pathinfo($filename, PATHINFO_EXTENSION) === $allowedExtension && file_exists($filepath)) {
        file_put_contents($filepath, $_POST['content']);
        $message = '✅ Uloženo.';
    } else {
        $message = '❌ Chyba při ukládání.';
    }
}

// === Načtení obsahu ===
$content = '';
if ($filename && pathinfo($filename, PATHINFO_EXTENSION) === $allowedExtension) {
    $filepath = $baseDir . $filename;
    if (file_exists($filepath)) {
        $content = file_get_contents($filepath);
    }
}

// === Seznam souborů ===
$files = [];
if (is_dir($baseDir)) {
    foreach (scandir($baseDir) as $f) {
        if ($f !== '.' && $f !== '..' && pathinfo($f, PATHINFO_EXTENSION) === $allowedExtension) {
            $files[] = $f;
        }
    }
    sort($files);
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>📝 TXT Editor – docs_man</title>
    <link rel="stylesheet" href="css.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="container">

<header>
    <h1>📝 TXT Editor – <code><?= htmlspecialchars($baseDir) ?></code></h1>
</header>

<?php if ($message): ?>
    <div class="message"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<div class="create-section">
    <form method="post" class="inline-form">
        <input type="text" name="create" placeholder="Název nového souboru (bez .txt)" required>
        <button type="submit">➕ Vytvořit</button>
    </form>
</div>

<div class="files-list">
    <h2>📁 Soubory</h2>
    <?php if (empty($files)): ?>
        <p class="empty">Žádné .txt soubory.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Soubor</th>
                    <th>Akce</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($files as $file): ?>
                    <tr>
                        <td><code><?= htmlspecialchars($file) ?></code></td>
                        <td class="actions">
                            <a href="?file=<?= urlencode($file) ?>" title="Náhled"><i class="fas fa-eye"></i></a>
                            <a href="?file=<?= urlencode($file) ?>" title="Editovat"><i class="fas fa-edit"></i></a>
                            <!-- Přejmenování -->
                            <a href="#" onclick="renameFile('<?= addslashes(htmlspecialchars($file)) ?>'); return false;" title="Přejmenovat">
                                <i class="fas fa-sync-alt"></i>
                            </a>
                            <!-- Mazání -->
                            <a href="?action=delete&file=<?= urlencode($file) ?>" 
                               title="Smazat" 
                               onclick="return confirm('Smazat <?= addslashes(htmlspecialchars($file)) ?>?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<!-- Skrytý formulář pro přejmenování -->
<div id="rename-form" style="display:none; margin:20px 0; padding:15px; background:#252526; border-radius:6px;">
    <h3>🔁 Přejmenovat soubor</h3>
    <form method="post" id="rename-form-element">
        <input type="hidden" name="rename_old" id="rename_old">
        <input type="text" name="rename_new" id="rename_new" placeholder="Nový název (bez .txt)" required style="width:250px; padding:8px; margin-right:10px;">
        <button type="submit" class="btn-rename">Použít</button>
        <button type="button" onclick="document.getElementById('rename-form').style.display='none';">Zrušit</button>
    </form>
</div>

<?php if ($filename): ?>
    <div class="editor-section">
        <h2>✏️ Editace: <code><?= htmlspecialchars($filename) ?></code></h2>
        <form method="post">
            <input type="hidden" name="save" value="1">
            <textarea name="content" spellcheck="false"><?= htmlspecialchars($content) ?></textarea>
            <div class="editor-actions">
                <button type="submit">💾 Uložit</button>
                <a href="." class="btn-secondary">← Zpět</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<script>
function renameFile(filename) {
    document.getElementById('rename_old').value = filename;
    document.getElementById('rename_new').value = filename.replace(/\.txt$/, '');
    document.getElementById('rename-form').style.display = 'block';
    document.getElementById('rename_new').focus();
}
</script>

</div>
</body>
</html>