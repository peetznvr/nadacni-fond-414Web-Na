<?php
/**
 * Název modulu: Novinky (čtení)
 * Účel: Zobrazení novinek na webu pro všechny schválené uživatele (level 0–10).
 * Přístup: všichni schválení uživatelé (level 0 až 10)
 * Závislosti:
 *    /config/config.php (DB připojení)
 *    /css/global.css (vzhled)
 *    Google Analytics (G0Y540HBY5B)
 */

session_start();

// === NAČTENÍ KONFIGURACE ===
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

// === KONTROLA PŘÍSTUPU ===
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    if (!defined('MODUL')) {
        header('Location: /prihlaseni.php');
        exit;
    } else {
        echo '<p class="alert error">❌ Nejste přihlášen(a).</p>';
        return;
    }
}

if (!isset($_SESSION['stav']) || $_SESSION['stav'] !== 'schvaleny') {
    if (!defined('MODUL')) {
        header('Location: /system/cekani/');
        exit;
    } else {
        echo '<p class="alert error">❌ Váš účet čeká na schválení.</p>';
        return;
    }
}

if (!isset($_SESSION['level']) || $_SESSION['level'] < 0 || $_SESSION['level'] > 10) {
    if (!defined('MODUL')) {
        header('Location: /profil/');
        exit;
    } else {
        echo '<p class="alert error">❌ Neoprávněný přístup.</p>';
        return;
    }
}

if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
    session_destroy();
    if (!defined('MODUL')) {
        header('Location: /prihlaseni.php');
        exit;
    } else {
        echo '<p class="alert error">❌ Chybí identifikace uživatele.</p>';
        return;
    }
}

// === NAČTENÍ NOVINEK ===
$stmt = $pdo->query("SELECT id, titulek, obsah, datum FROM news ORDER BY datum DESC");
$novinky = $stmt->fetchAll(PDO::FETCH_ASSOC);

// === VÝSTUP ===
if (!defined('MODUL')) {
    echo '<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novinky — Nadační fond 414</title>
    <link rel="stylesheet" href="/css/global.css">
    <!-- Google Analytics -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G0Y540HBY5B"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag(\'js\', new Date());
        gtag(\'config\', \'G0Y540HBY5B\');
    </script>
    <script>
        document.addEventListener(\'DOMContentLoaded\', () => {
            const saved = localStorage.getItem(\'adminDarkMode\');
            const prefersDark = window.matchMedia(\'(prefers-color-scheme: dark)\').matches;
            document.documentElement.className = (saved === \'true\' || (saved === null && prefersDark))
                ? \'themedark\'
                : \'themelight\';
        });
    </script>
</head>
<body>

<div class="container news-module">
    <h1>📰 Novinky</h1>';
}

echo '<div class="card">';
if ($novinky) {
    foreach ($novinky as $novinka) {
        echo '<div class="news-item">
            <h2>' . htmlspecialchars($novinka['titulek'], ENT_QUOTES, 'UTF-8') . '</h2>
            <small class="news-date">' . date('j.n.Y H:i', strtotime($novinka['datum'])) . '</small>
            <div class="news-content">' . nl2br(htmlspecialchars($novinka['obsah'], ENT_QUOTES, 'UTF-8')) . '</div>
        </div>';
    }
} else {
    echo '<p>Žádné novinky nebyly zatím publikovány.</p>';
}
echo '</div>';

if (!defined('MODUL')) {
    echo '</body>
</html>';
}
?>