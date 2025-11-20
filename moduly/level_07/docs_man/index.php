<?php
session_start();

require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    die('<h3>⛔ Nejste přihlášen.</h3>');
}

// 📁 Cesta k dokumentům
$docsPath = DOCS_MAN_PATH;

if (!is_dir($docsPath)) {
    die('<h3>📁 Adresář neexistuje: ' . htmlspecialchars($docsPath) . '</h3>');
}

$files = array_filter(scandir($docsPath), function($f) use ($docsPath) {
    return !in_array($f, ['.', '..']) && is_file($docsPath . '/' . $f);
});

$allowedFiles = array_flip($files);

?><!DOCTYPE html>
<html>
<head>
    <title>Chráněné dokumenty</title>
    <meta charset="utf-8">
    <style>body{font-family:sans-serif;padding:30px;background:#f9f9f9} a{color:#0066cc;font-weight:bold;text-decoration:none} a:hover{text-decoration:underline} li{margin:10px 0;padding:12px;background:white;border-radius:6px;box-shadow:0 1px 3px rgba(0,0,0,0.1)}</style>
</head>
<body>
    <h2>📂 Dokumenty</h2>
    <?php if (empty($files)): ?>
        <p>📭 Žádné soubory k zobrazení.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($files as $file): ?>
                <li><a href="?download=<?= urlencode($file) ?>"><?= htmlspecialchars($file) ?></a></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php
    if (isset($_GET['download'])) {
        $file = basename($_GET['download']);
        if (!isset($allowedFiles[$file])) {
            die('<p style="color:red">❌ Nepovolený soubor.</p>');
        }
        $path = $docsPath . '/' . $file;
        if (!file_exists($path) || !is_file($path)) {
            die('<p style="color:red">❌ Soubor neexistuje.</p>');
        }
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . rawurlencode($file) . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }
    ?>
</body>
</html>