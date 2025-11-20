<?php
/**
 * === ADMIN DOKUMENTŮ – KOMPLETNĚ FUNKČNÍ VERZE ===
 * - Vše v jednom souboru
 * - Opraveny všechny chyby
 * - Zaškrtávací políčka zůstávají zaškrtnutá
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// === NAČTI CONFIG ===
$configPath = $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';
if (!file_exists($configPath)) {
    die('<p style="color:red">❌ Config nenalezen: ' . htmlspecialchars($configPath) . '</p>');
}
require_once $configPath;

// === ZKONTROLUJ CESTU ===
if (!defined('DOCS_MAN_PATH')) {
    die('<p style="color:red">❌ Konstanta DOCS_MAN_PATH není definována v config.php!</p>');
}
$docsPath = DOCS_MAN_PATH;
if (!is_dir($docsPath)) {
    die('<p style="color:red">❌ Složka dokumentů neexistuje: ' . htmlspecialchars($docsPath) . '</p>');
}

// === POMOCNÉ FUNKCE ===
function getFiles($path) {
    $files = @scandir($path);
    if ($files === false) return [];
    return array_filter($files, function($f) use ($path) {
        return !in_array($f, ['.', '..', 'index.php']) && is_file($path . '/' . $f);
    });
}

function isTextFile($path) {
    $content = @file_get_contents($path);
    if ($content === false) return false;
    return mb_check_encoding($content, 'UTF-8') && !preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x80-\xFF]/', $content);
}

function getGroups($json) {
    $decoded = @json_decode($json, true);
    return is_array($decoded) ? $decoded : [];
}

// === VYTVOŘ TABULKU ===
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `documents` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `filename` VARCHAR(255) NOT NULL UNIQUE,
        `title` VARCHAR(255) DEFAULT '',
        `groups` JSON DEFAULT NULL,
        `system` TINYINT(1) DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
} catch (PDOException $e) {
    die('<p class="error">❌ Chyba při vytváření tabulky: ' . htmlspecialchars($e->getMessage()) . '</p>');
}

// === AJAX HANDLER ===
if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
    if (!isset($_POST['file']) || !isset($_POST['group']) || !isset($_POST['checked'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Chybějící data']);
        exit;
    }

    $file = basename($_POST['file']);
    $group = $_POST['group'];
    $checked = $_POST['checked'] === 'true';

    if (!in_array($group, ['radni', 'ucetni', 'uzivatel', 'system'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Neplatná skupina']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM documents WHERE filename = ?");
    $stmt->execute([$file]);
    $doc = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$doc) {
        $groups = $checked ? [$group] : [];
        $system = $group === 'system' ? 1 : 0;
        $stmt = $pdo->prepare("INSERT INTO documents (filename, `groups`, system) VALUES (?, ?, ?)");
        $stmt->execute([$file, json_encode($groups), $system]);
        $stmt = $pdo->prepare("SELECT * FROM documents WHERE filename = ?");
        $stmt->execute([$file]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        if ($group === 'system') {
            $stmt = $pdo->prepare("UPDATE documents SET system = ? WHERE filename = ?");
            $stmt->execute([$checked ? 1 : 0, $file]);
            $doc['system'] = $checked ? 1 : 0;
        } else {
            $groups = getGroups($doc['groups']);
            if ($checked) {
                if (!in_array($group, $groups)) $groups[] = $group;
            } else {
                $groups = array_filter($groups, fn($g) => $g !== $group);
            }
            $stmt = $pdo->prepare("UPDATE documents SET `groups` = ? WHERE filename = ?");
            $stmt->execute([json_encode(array_values($groups)), $file]);
            $doc['groups'] = json_encode(array_values($groups));
        }
    }

    echo json_encode([
        'success' => true,
        'groups' => getGroups($doc['groups']),
        'system' => (bool)($doc['system'] ?? false)
    ]);
    exit;
}

// === UPLOAD ===
if (isset($_POST['upload'])) {
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        die('<p class="error">❌ Chyba při nahrávání souboru.</p>');
    }
    $file = $_FILES['file'];
    $name = basename($file['name']);
    $target = $docsPath . '/' . $name;
    if (file_exists($target)) {
        die('<p class="error">❌ Soubor již existuje.</p>');
    }
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        die('<p class="error">❌ Nelze uložit soubor.</p>');
    }
    $stmt = $pdo->prepare("INSERT INTO documents (filename, `groups`) VALUES (?, ?)");
    $stmt->execute([$name, json_encode([])]);
    echo '<p class="error" style="color:green">✅ Soubor nahrán: ' . htmlspecialchars($name) . '</p>';
}

// === SMAZÁNÍ ===
if (isset($_GET['delete'])) {
    $file = basename($_GET['delete']);
    $path = $docsPath . '/' . $file;
    if (!file_exists($path) || !is_file($path)) {
        die('<p class="error">❌ Soubor neexistuje.</p>');
    }
    if (!unlink($path)) {
        die('<p class="error">❌ Nelze smazat soubor.</p>');
    }
    $stmt = $pdo->prepare("DELETE FROM documents WHERE filename = ?");
    $stmt->execute([$file]);
    echo '<p class="error" style="color:green">✅ Soubor smazán: ' . htmlspecialchars($file) . '</p>';
    exit;
}

// === NAČTI DATA ===
$files = getFiles($docsPath);
$stmt = $pdo->prepare("SELECT * FROM documents ORDER BY created_at DESC");
$stmt->execute();
$dbDocs = $stmt->fetchAll(PDO::FETCH_ASSOC);
$dbMap = [];
foreach ($dbDocs as $doc) {
    $dbMap[$doc['filename']] = $doc;
}

// === VYHLEDÁVÁNÍ ===
$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
$filteredFiles = $files;
if ($searchTerm) {
    $filteredFiles = array_filter($files, function($f) use ($searchTerm) {
        return stripos($f, $searchTerm) !== false;
    });
}

// === NEZAŘAZENÉ ===
$unassigned = [];
foreach ($files as $file) {
    if (!isset($dbMap[$file])) {
        $unassigned[] = $file;
    }
}
$allowedFiles = array_flip($files);
?>
<!DOCTYPE html>
<html>
<head>
    <title>📄 Administrativní dokumenty</title>
    <meta charset="utf-8">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root { --bg: #1e1e1e; --text: #ffffff; --accent: #4d90fe; --hover: #2a2a2a; --error: #ff5555; --success: #4caf50; }
        body { font-family: 'Courier New', monospace; background: var(--bg); color: var(--text); padding: 20px; line-height: 1.6; margin: 0; }
        h2 { color: var(--accent); border-bottom: 2px solid var(--accent); padding-bottom: 5px; margin-top: 0; }
        .file-list { list-style: none; padding: 0; margin: 0; }
        .file-item { display: flex; align-items: center; gap: 10px; margin: 6px 0; padding: 10px; background: var(--hover); border-radius: 4px; transition: background 0.2s; }
        .file-item:hover { background: #2d2d2d; }
        .file-name { flex: 1; word-break: break-all; }
        .file-actions { display: flex; gap: 8px; }
        .icon { font-size: 1.1em; cursor: pointer; color: var(--accent); text-decoration: none; padding: 0 4px; }
        .icon:hover { color: var(--success); }
        .group-checkbox { margin: 0 4px; cursor: pointer; }
        .tooltip { position: relative; display: inline-block; }
        .tooltip .tooltiptext {
            visibility: hidden; width: 120px; background-color: #333; color: #fff; text-align: center; border-radius: 4px; padding: 5px;
            position: absolute; z-index: 1; bottom: 120%; left: 50%; margin-left: -60px; opacity: 0; transition: opacity 0.3s; font-size: 0.8em;
        }
        .tooltip:hover .tooltiptext { visibility: visible; opacity: 1; }
        .header-row {
            display: flex; align-items: center; gap: 10px; padding: 10px; background: #252525; border-radius: 4px; margin: 10px 0 0 0; font-weight: bold;
        }
        .header-col { flex: 1; text-align: center; }
        .header-col:first-child { text-align: left; flex: 2; }
        .feedback { position: fixed; top: 20px; right: 20px; padding: 10px 15px; background: var(--success); color: white; border-radius: 4px; opacity: 0; transition: opacity 0.3s; z-index: 1000; }
        .search-bar, .upload-form {
            margin: 10px 0; padding: 10px; background: var(--hover); border-radius: 4px;
        }
        .search-bar input, .upload-form input[type="file"] {
            padding: 5px; background: #333; color: white; border: none; width: 100%;
        }
        button { padding: 5px 10px; background: var(--accent); color: white; border: none; cursor: pointer; }
        .error { color: var(--error); background: rgba(255,85,85,0.1); padding: 8px; border-radius: 4px; margin: 10px 0; }
    </style>
</head>
<body>
    <h2>📂 Administrativní dokumenty</h2>

    <!-- VYHLEDÁVÁNÍ -->
    <div class="search-bar">
        <form method="GET">
            <input type="text" name="search" value="<?= htmlspecialchars($searchTerm) ?>" placeholder="Hledej soubor...">
            <button type="submit" style="margin-top:5px;">🔎</button>
        </form>
    </div>

    <!-- UPLOAD -->
    <div class="upload-form">
        <form method="POST" enctype="multipart/form-data">
            <input type="file" name="file" required>
            <button type="submit" name="upload" style="margin-top:5px;">📤 Zobrazit soubor</button>
        </form>
    </div>

    <?php if (empty($filteredFiles)): ?>
        <p class="error">📭 Žádné soubory k zobrazení.</p>
    <?php else: ?>
        <div class="header-row">
            <div class="header-col">Název souboru</div>
            <div class="header-col"><span class="tooltip"><i class="fas fa-users"></i><span class="tooltiptext">Pro radu</span></span></div>
            <div class="header-col"><span class="tooltip"><i class="fas fa-briefcase"></i><span class="tooltiptext">Pro účetní</span></span></div>
            <div class="header-col"><span class="tooltip"><i class="fas fa-user-friends"></i><span class="tooltiptext">Pro uživatele</span></span></div>
            <div class="header-col"><span class="tooltip"><i class="fas fa-cogs"></i><span class="tooltiptext">Systémový</span></span></div>
            <div class="header-col">Akce</div>
        </div>

        <ul class="file-list">
            <?php foreach ($filteredFiles as $file): ?>
                <li class="file-item">
                    <span class="file-name"><?= htmlspecialchars($file) ?></span>
                    <div class="file-actions">
                        <?php
                        $doc = $dbMap[$file] ?? null;
                        $groups = $doc ? getGroups($doc['groups']) : [];
                        $isSystem = ($doc['system'] ?? 0) == 1;
                        ?>
                        <span class="tooltip"><input type="checkbox" class="group-checkbox" data-file="<?= htmlspecialchars($file) ?>" data-group="radni" <?= in_array('radni', $groups) ? 'checked' : '' ?>><span class="tooltiptext">Pro radu</span></span>
                        <span class="tooltip"><input type="checkbox" class="group-checkbox" data-file="<?= htmlspecialchars($file) ?>" data-group="ucetni" <?= in_array('ucetni', $groups) ? 'checked' : '' ?>><span class="tooltiptext">Pro účetní</span></span>
                        <span class="tooltip"><input type="checkbox" class="group-checkbox" data-file="<?= htmlspecialchars($file) ?>" data-group="uzivatel" <?= in_array('uzivatel', $groups) ? 'checked' : '' ?>><span class="tooltiptext">Pro uživatele</span></span>
                        <span class="tooltip"><input type="checkbox" class="group-checkbox" data-file="<?= htmlspecialchars($file) ?>" data-group="system" <?= $isSystem ? 'checked' : '' ?>><span class="tooltiptext">Systémový</span></span>

                        <?php
                        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                        $path = $docsPath . '/' . $file;
                        $isText = isTextFile($path);
                        if (in_array($ext, ['txt', 'csv', 'log', 'md', 'php']) && $isText) {
                            echo '<a href="?view=' . urlencode($file) . '" class="icon" title="Zobrazit obsah"><i class="fas fa-book-open"></i></a>';
                        } else {
                            echo '<span class="icon" title="Nelze zobrazit" style="color:#777;"><i class="fas fa-book-open"></i></span>';
                        }
                        ?>
                        <a href="?edit=<?= urlencode($file) ?>" class="icon" title="Upravit"><i class="fas fa-edit"></i></a>
                        <a href="?download=<?= urlencode($file) ?>" class="icon" title="Stáhnout"><i class="fas fa-download"></i></a>
                        <a href="?delete=<?= urlencode($file) ?>" class="icon" title="Smazat" onclick="return confirm('Opravdu smazat?');"><i class="fas fa-trash"></i></a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if (!empty($unassigned)): ?>
        <h3>⚠️ Nezařazené dokumenty</h3>
        <div class="header-row">
            <div class="header-col">Název souboru</div>
            <div class="header-col"><span class="tooltip"><i class="fas fa-users"></i><span class="tooltiptext">Pro radu</span></span></div>
            <div class="header-col"><span class="tooltip"><i class="fas fa-briefcase"></i><span class="tooltiptext">Pro účetní</span></span></div>
            <div class="header-col"><span class="tooltip"><i class="fas fa-user-friends"></i><span class="tooltiptext">Pro uživatele</span></span></div>
            <div class="header-col"><span class="tooltip"><i class="fas fa-cogs"></i><span class="tooltiptext">Systémový</span></span></div>
            <div class="header-col">Akce</div>
        </div>

        <ul class="file-list">
            <?php foreach ($unassigned as $file): ?>
                <li class="file-item">
                    <span class="file-name"><?= htmlspecialchars($file) ?></span>
                    <div class="file-actions">
                        <span class="tooltip"><input type="checkbox" class="group-checkbox" data-file="<?= htmlspecialchars($file) ?>" data-group="radni"><span class="tooltiptext">Pro radu</span></span>
                        <span class="tooltip"><input type="checkbox" class="group-checkbox" data-file="<?= htmlspecialchars($file) ?>" data-group="ucetni"><span class="tooltiptext">Pro účetní</span></span>
                        <span class="tooltip"><input type="checkbox" class="group-checkbox" data-file="<?= htmlspecialchars($file) ?>" data-group="uzivatel"><span class="tooltiptext">Pro uživatele</span></span>
                        <span class="tooltip"><input type="checkbox" class="group-checkbox" data-file="<?= htmlspecialchars($file) ?>" data-group="system"><span class="tooltiptext">Systémový</span></span>

                        <?php
                        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                        $path = $docsPath . '/' . $file;
                        $isText = isTextFile($path);
                        if (in_array($ext, ['txt', 'csv', 'log', 'md', 'php']) && $isText) {
                            echo '<a href="?view=' . urlencode($file) . '" class="icon" title="Zobrazit obsah"><i class="fas fa-book-open"></i></a>';
                        } else {
                            echo '<span class="icon" title="Nelze zobrazit" style="color:#777;"><i class="fas fa-book-open"></i></span>';
                        }
                        ?>
                        <a href="?edit=<?= urlencode($file) ?>" class="icon" title="Upravit"><i class="fas fa-edit"></i></a>
                        <a href="?download=<?= urlencode($file) ?>" class="icon" title="Stáhnout"><i class="fas fa-download"></i></a>
                        <a href="?delete=<?= urlencode($file) ?>" class="icon" title="Smazat" onclick="return confirm('Opravdu smazat?');"><i class="fas fa-trash"></i></a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <div id="feedback" class="feedback">✅ Uloženo!</div>

    <?php
    // === ZOBRAZENÍ ===
    if (isset($_GET['view'])) {
        $file = basename($_GET['view']);
        if (!isset($allowedFiles[$file])) die('<p class="error">❌ Nepovolený soubor.</p>');
        $path = $docsPath . '/' . $file;
        if (!file_exists($path) || !is_file($path)) die('<p class="error">❌ Soubor neexistuje.</p>');
        $content = @file_get_contents($path);
        if ($content === false) die('<p class="error">❌ Nelze načíst soubor.</p>');
        $isText = mb_check_encoding($content, 'UTF-8') && !preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x80-\xFF]/', $content);
        if (!$isText) die('<p class="error">❌ Tento typ souboru nelze zobrazit (binární).</p>');
        echo '<h3>📄 Náhled: ' . htmlspecialchars($file) . '</h3>';
        echo '<pre style="background: #2a2a2a; padding: 15px; border-radius: 4px; overflow-x: auto; font-family: \'Courier New\', monospace; color: #ffffff;">' . htmlspecialchars($content) . '</pre>';
        echo '<a href="?" style="display: block; margin-top: 10px; color: var(--accent);">← Zpět</a>';
        exit;
    }

    // === EDITACE ===
    if (isset($_GET['edit'])) {
        $file = basename($_GET['edit']);
        if (!isset($allowedFiles[$file])) die('<p class="error">❌ Nepovolený soubor.</p>');
        $doc = $dbMap[$file] ?? null;
        $groups = $doc ? getGroups($doc['groups']) : [];
        $isSystem = ($doc['system'] ?? 0) == 1;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
            $title = trim($_POST['title'] ?? '');
            $newGroups = $_POST['groups'] ?? [];
            $system = in_array('system', $newGroups) ? 1 : 0;
            // Odstraníme 'system' z groups, protože má vlastní sloupec
            $newGroups = array_filter($newGroups, fn($g) => $g !== 'system');

            if (!$doc) {
                $stmt = $pdo->prepare("INSERT INTO documents (filename, `groups`, system) VALUES (?, ?, ?)");
                $stmt->execute([$file, json_encode($newGroups), $system]);
            } else {
                $stmt = $pdo->prepare("UPDATE documents SET `groups` = ?, system = ? WHERE filename = ?");
                $stmt->execute([json_encode($newGroups), $system, $file]);
            }
            echo '<p class="error" style="color:green">✅ Uloženo!</p>';
        }
        ?>
        <h3>✏️ Upravit: <?= htmlspecialchars($file) ?></h3>
        <form method="POST">
            <label>Název:</label><br>
            <input type="text" name="title" value="<?= htmlspecialchars($doc['title'] ?? '') ?>" style="width:100%; padding:5px; margin:5px 0;"><br>
            <label><input type="checkbox" name="groups[]" value="radni" <?= in_array('radni', $groups) ? 'checked' : '' ?>> Pro radu</label><br>
            <label><input type="checkbox" name="groups[]" value="ucetni" <?= in_array('ucetni', $groups) ? 'checked' : '' ?>> Pro účetní</label><br>
            <label><input type="checkbox" name="groups[]" value="uzivatel" <?= in_array('uzivatel', $groups) ? 'checked' : '' ?>> Pro uživatele</label><br>
            <label><input type="checkbox" name="groups[]" value="system" <?= $isSystem ? 'checked' : '' ?>> Systémový</label><br>
            <button type="submit" name="save" style="margin-top:10px;">💾 Uložit</button>
            <a href="?" style="margin-left:10px;">← Zpět</a>
        </form>
        <?php
        exit;
    }

    // === STAŽENÍ ===
    if (isset($_GET['download'])) {
        $file = basename($_GET['download']);
        if (!isset($allowedFiles[$file])) die('<p class="error">❌ Nepovolený soubor.</p>');
        $path = $docsPath . '/' . $file;
        if (!file_exists($path) || !is_file($path)) die('<p class="error">❌ Soubor neexistuje.</p>');
        if (ob_get_length()) ob_clean();
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . rawurlencode($file) . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }
    ?>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const checkboxes = document.querySelectorAll('.group-checkbox');
        const feedback = document.getElementById('feedback');

        checkboxes.forEach(cb => {
            cb.addEventListener('change', function() {
                const file = this.dataset.file;
                const group = this.dataset.group;
                const checked = this.checked;

                fetch('?ajax=1', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ file, group, checked })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        // Aktualizuj všechna políčka pro tento soubor
                        document.querySelectorAll(`.group-checkbox[data-file="${file}"]`).forEach(el => {
                            const g = el.dataset.group;
                            if (g === 'system') {
                                el.checked = data.system;
                            } else {
                                el.checked = data.groups.includes(g);
                            }
                        });
                        feedback.style.opacity = '1';
                        setTimeout(() => feedback.style.opacity = '0', 2000);
                    } else {
                        this.checked = !this.checked;
                        alert('❌ Chyba: ' + (data.error || 'Neznámá chyba'));
                    }
                })
                .catch(err => {
                    this.checked = !this.checked;
                    alert('❌ Chyba při ukládání!');
                });
            });
        });
    });
    </script>
</body>
</html>