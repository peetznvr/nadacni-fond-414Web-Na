<?php
// === organize_php_files.php – s opravou vnořených složek ===
$scriptName = basename(__FILE__);

function findPhpFiles($dir, $baseDir) {
    $files = [];
    $items = scandir($dir);
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_file($path) && pathinfo($item, PATHINFO_EXTENSION) === 'php') {
            // Ignoruj index.php a tento skript
            if ($item === 'index.php' || $item === $scriptName) continue;

            // === OCHRANA: ignoruj soubory ve složkách, které mají stejný název jako soubor BEZ přípony a už mají index.php ===
            $fileBasename = pathinfo($item, PATHINFO_FILENAME);
            $parentDirName = basename($dir);
            $indexPath = $dir . DIRECTORY_SEPARATOR . 'index.php';

            if ($fileBasename === $parentDirName && is_file($indexPath)) {
                continue; // už byl zpracován
            }

            $relativePath = str_replace($baseDir . DIRECTORY_SEPARATOR, '', $path);
            $files[] = [
                'full' => $path,
                'relative' => $relativePath,
                'dirname' => dirname($relativePath),
                'filename' => $item,
                'basename' => $fileBasename
            ];
        } elseif (is_dir($path)) {
            $files = array_merge($files, findPhpFiles($path, $baseDir));
        }
    }
    return $files;
}

// === Funkce pro opravu vnořených složek ===
function fixNestedDirs($dir, $baseDir, &$log) {
    $items = scandir($dir);
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_dir($path)) {
            $parentDirName = basename($dir);
            if ($item === $parentDirName) {
                // Nalezena vnořená složka s názvem jako rodič!
                $nestedIndexPath = $path . DIRECTORY_SEPARATOR . 'index.php';
                if (is_file($nestedIndexPath)) {
                    $targetPath = $dir . DIRECTORY_SEPARATOR . 'index.php';
                    if (!is_file($targetPath)) {
                        if (rename($nestedIndexPath, $targetPath)) {
                            $log[] = "✅ Opraveno: $nestedIndexPath → $targetPath";
                            // Odstranit prázdnou složku
                            if (is_dir_empty($path)) {
                                rmdir($path);
                                $log[] = "🗑️  Složka $path smazána.";
                            }
                        } else {
                            $log[] = "❌ Chyba při přesunu: $nestedIndexPath";
                        }
                    } else {
                        $log[] = "ℹ️ Už existuje: $targetPath – nechávám beze změny.";
                    }
                } else {
                    $log[] = "ℹ️ Složka $path nemá index.php – nechávám.";
                }
            }
            // Rekurze do podsložek
            fixNestedDirs($path, $baseDir, $log);
        }
    }
}

function is_dir_empty($dir) {
    return count(scandir($dir)) == 2; // jen . a ..
}

$baseDir = __DIR__;
$allPhpFiles = findPhpFiles($baseDir, $baseDir);
$message = '';
$log = [];

// === Zpracování požadavků ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- Oprava vnořených složek ---
    if (isset($_POST['fix_nested'])) {
        fixNestedDirs($baseDir, $baseDir, $log);
        if (!empty($log)) {
            $message = "<div class=\"alert success\">" . implode("<br>", array_map('htmlspecialchars', $log)) . "</div>";
        } else {
            $message = '<div class="alert info">ℹ️ Žádné vnořené složky k opravě.</div>';
        }
        $allPhpFiles = findPhpFiles($baseDir, $baseDir); // obnov seznam
    }
    // --- Hromadné akce ---
    elseif (isset($_POST['bulk_action'])) {
        $bulkAction = $_POST['bulk_action'];
        $selected = $_POST['selected'] ?? [];

        if (empty($selected)) {
            $message = '<div class="alert warning">❗ Nejsou vybrány žádné soubory.</div>';
        } else {
            $success = 0;
            $error = 0;

            foreach ($selected as $fileKey) {
                $file = null;
                foreach ($allPhpFiles as $f) {
                    if ($f['relative'] === $fileKey) {
                        $file = $f;
                        break;
                    }
                }
                if (!$file) continue;

                $folderName = $file['basename'];
                $targetDir = $file['dirname'] ? 
                    $baseDir . DIRECTORY_SEPARATOR . $file['dirname'] . DIRECTORY_SEPARATOR . $folderName :
                    $baseDir . DIRECTORY_SEPARATOR . $folderName;
                $newPath = $targetDir . DIRECTORY_SEPARATOR . 'index.php';

                if ($bulkAction === 'create_dirs') {
                    if (is_dir($targetDir)) {
                        $success++;
                    } else {
                        if (mkdir($targetDir, 0755, true)) {
                            $success++;
                        } else {
                            $error++;
                        }
                    }
                } elseif ($bulkAction === 'move_files') {
                    if (!is_dir($targetDir)) {
                        $error++;
                    } else {
                        if (is_file($newPath)) {
                            $success++; // už hotovo
                        } else {
                            if (rename($file['full'], $newPath)) {
                                $success++;
                            } else {
                                $error++;
                            }
                        }
                    }
                }
            }

            if ($bulkAction === 'create_dirs') {
                $message = "<div class=\"alert success\">✅ Vytvořeno $success složek. Chyb: $error.</div>";
            } else {
                $message = "<div class=\"alert success\">✅ Přesunuto $success souborů jako index.php. Chyb: $error.</div>";
                $allPhpFiles = findPhpFiles($baseDir, $baseDir);
            }
        }
    }
    // --- Jednotlivé akce ---
    elseif (isset($_POST['action'])) {
        $action = $_POST['action'];
        $fileKey = $_POST['file_key'] ?? '';

        $selectedFile = null;
        foreach ($allPhpFiles as $f) {
            if ($f['relative'] === $fileKey) {
                $selectedFile = $f;
                break;
            }
        }

        if (!$selectedFile) {
            $message = '<div class="alert error">❌ Neplatný soubor.</div>';
        } else {
            $folderName = $selectedFile['basename'];
            $targetDir = $selectedFile['dirname'] ? 
                $baseDir . DIRECTORY_SEPARATOR . $selectedFile['dirname'] . DIRECTORY_SEPARATOR . $folderName :
                $baseDir . DIRECTORY_SEPARATOR . $folderName;
            $newPath = $targetDir . DIRECTORY_SEPARATOR . 'index.php';

            if ($action === 'create_dir') {
                if (is_dir($targetDir)) {
                    $message = "<div class=\"alert info\">ℹ️ Složka <strong>" . htmlspecialchars($targetDir) . "</strong> již existuje.</div>";
                } else {
                    if (mkdir($targetDir, 0755, true)) {
                        $message = "<div class=\"alert success\">✅ Složka <strong>" . htmlspecialchars($targetDir) . "</strong> vytvořena.</div>";
                    } else {
                        $message = '<div class="alert error">❌ Nelze vytvořit složku.</div>';
                    }
                }
            } elseif ($action === 'move_file') {
                if (!is_dir($targetDir)) {
                    $message = "<div class=\"alert warning\">❗ Nejprve vytvoř složku (tlačítko vlevo).</div>";
                } else {
                    if (is_file($newPath)) {
                        $message = "<div class=\"alert info\">ℹ️ Cílový soubor <strong>" . htmlspecialchars(str_replace($baseDir . DIRECTORY_SEPARATOR, '', $newPath)) . "</strong> již existuje.</div>";
                    } else {
                        if (rename($selectedFile['full'], $newPath)) {
                            $message = "<div class=\"alert success\">✅ Soubor <strong>" . htmlspecialchars($selectedFile['relative']) . "</strong> přesunut do <strong>" . htmlspecialchars(str_replace($baseDir . DIRECTORY_SEPARATOR, '', $targetDir)) . "/index.php</strong>.</div>";
                            $allPhpFiles = findPhpFiles($baseDir, $baseDir);
                        } else {
                            $message = '<div class="alert error">❌ Chyba při přesunu souboru.</div>';
                        }
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Organizátor PHP souborů</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: #0f0f0f;
            color: #e0e0e0;
            font-family: 'Segoe UI', system-ui, monospace;
            line-height: 1.6;
            padding: 20px;
        }
        .container {
            max-width: 950px;
            margin: 0 auto;
        }
        header {
            text-align: center;
            padding: 20px 0;
            border-bottom: 1px solid #333;
            margin-bottom: 20px;
        }
        h1 {
            font-size: 1.8rem;
            color: #4fc3f7;
            margin-bottom: 8px;
        }
        .subtitle {
            color: #aaa;
            font-size: 0.95rem;
        }
        .alert {
            padding: 12px;
            margin: 15px 0;
            border-radius: 6px;
            font-weight: 500;
        }
        .alert.success { background: #002e00; color: #69f0ae; border-left: 4px solid #00c853; }
        .alert.error { background: #2e0000; color: #ff5252; border-left: 4px solid #ff1744; }
        .alert.warning { background: #2e2000; color: #ffd600; border-left: 4px solid #ffab00; }
        .alert.info { background: #001f2e; color: #4fc3f7; border-left: 4px solid #29b6f6; }
        .bulk-actions {
            background: #1a1a1a;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            align-items: center;
        }
        .btn {
            padding: 10px 16px;
            border: none;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
            transition: opacity 0.2s;
            font-size: 0.95rem;
        }
        .btn-primary { background: #292929; color: #4fc3f7; }
        .btn-success { background: #292929; color: #69f0ae; }
        .btn-select { background: #292929; color: #ffb300; }
        .file-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .file-item {
            background: #1a1a1a;
            border: 1px solid #333;
            border-radius: 8px;
            padding: 14px;
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .file-checkbox {
            width: 20px;
            height: 20px;
            accent-color: #4fc3f7;
        }
        .file-path {
            font-weight: bold;
            color: #81d4fa;
            flex: 1;
        }
        .buttons {
            display: flex;
            gap: 8px;
        }
        .empty {
            text-align: center;
            color: #777;
            padding: 30px;
            background: #151515;
            border-radius: 8px;
        }
        footer {
            text-align: center;
            margin-top: 30px;
            color: #555;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>🗂️ Organizátor PHP souborů</h1>
            <div class="subtitle">Oprava vnořených složek • Vše → složka/index.php • Rekurze</div>
        </header>

        <?php if ($message): ?>
            <?= $message ?>
        <?php endif; ?>

        <!-- Tlačítko pro opravu vnořených složek -->
        <form method="POST" style="margin-bottom:20px;">
            <button type="submit" name="fix_nested" class="btn btn-warning" style="background:#292929;color:#ff9800;">🔧 Opravit vnořené složky</button>
        </form>

        <?php if (empty($allPhpFiles)): ?>
            <div class="empty">
                <p>✅ Všechny soubory jsou organizovány!</p>
                <p>(Ignorovány: <code>index.php</code> a tento skript)</p>
            </div>
        <?php else: ?>
            <div class="bulk-actions">
                <button type="button" class="btn btn-select" onclick="toggleAll(true)">✅ Vybrat vše</button>
                <button type="button" class="btn btn-select" onclick="toggleAll(false)">❌ Zrušit výběr</button>
                
                <form method="POST" style="display:inline;" onsubmit="return confirm('Vytvořit vybrané složky?')">
                    <input type="hidden" name="bulk_action" value="create_dirs">
                    <button type="submit" class="btn btn-primary">📁 Vytvořit vybrané složky</button>
                </form>

                <form method="POST" style="display:inline;" onsubmit="return confirm('Přesunout vybrané soubory jako index.php?')">
                    <input type="hidden" name="bulk_action" value="move_files">
                    <button type="submit" class="btn btn-success">🔄 Přesunout vybrané jako index.php</button>
                </form>
            </div>

            <div class="file-list">
                <?php foreach ($allPhpFiles as $file): ?>
                    <div class="file-item">
                        <input type="checkbox" name="selected[]" value="<?= htmlspecialchars($file['relative']) ?>" class="file-checkbox">
                        <div class="file-path">📄 <?= htmlspecialchars($file['relative']) ?></div>
                        <div class="buttons">
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="file_key" value="<?= htmlspecialchars($file['relative']) ?>">
                                <input type="hidden" name="action" value="create_dir">
                                <button type="submit" class="btn btn-primary" style="padding:6px 10px;font-size:0.85rem;">📁 Složka</button>
                            </form>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="file_key" value="<?= htmlspecialchars($file['relative']) ?>">
                                <input type="hidden" name="action" value="move_file">
                                <button type="submit" class="btn btn-success" style="padding:6px 10px;font-size:0.85rem;">🔄 Na index.php</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <script>
                function toggleAll(check) {
                    document.querySelectorAll('.file-checkbox').forEach(cb => cb.checked = check);
                }
                document.querySelectorAll('form[method="POST"]').forEach(form => {
                    if (form.querySelector('[name="bulk_action"]')) {
                        form.addEventListener('submit', function(e) {
                            form.querySelectorAll('[name="selected[]"]').forEach(el => el.remove());
                            document.querySelectorAll('.file-checkbox:checked').forEach(cb => {
                                const inp = document.createElement('input');
                                inp.type = 'hidden';
                                inp.name = 'selected[]';
                                inp.value = cb.value;
                                form.appendChild(inp);
                            });
                        });
                    }
                });
            </script>
        <?php endif; ?>

        <footer>
            organize_php_files.php • Oprava /xxx/xxx/ • Vše ručně + automatizovaná oprava
        </footer>
    </div>
</body>
</html>