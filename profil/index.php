<?php
session_start();

// 1. Ověř, že uživatel je přihlášen
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    header('Location: /moduly/system/prihlaseni/?error=Nejste přihlášen.');
    exit;
}

// 2. Ověř, že účet je schválen
if (!isset($_SESSION['stav']) || $_SESSION['stav'] !== 'schvaleny') {
    header('Location: /moduly/system/cekani/');
    exit;
}

// Načteme data z DB
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

$stmt = $pdo->prepare("SELECT * FROM uzivatele WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$current_user = $stmt->fetch();

if (!$current_user) {
    session_destroy();
    header('Location: /moduly/system/prihlaseni/?error=Profil nebyl nalezen.');
    exit;
}

// Načteme název úrovně z DB
$stmt_level = $pdo->prepare("SELECT nazev FROM levely_nazvy WHERE level = ?");
$stmt_level->execute([$current_user['level']]);
$level_name = $stmt_level->fetchColumn() ?? 'Neznámý level';

// Avatar
$avatar_url = null;
if (!empty($current_user['foto_path']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/' . $current_user['foto_path'])) {
    $avatar_url = '/' . ltrim($current_user['foto_path'], '/');
}

// Počet oznámení
$notifications_count = 3;
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($level_name) ?> — <?= htmlspecialchars($current_user['jmeno']) ?> — NF414</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css.css">
</head>
<body class="dark-mode">

<header>
    <div class="logo">NF414 – <?= htmlspecialchars($level_name) ?></div>
    <div class="user-actions">
        <button class="mobile-toggle" id="toggleLeft">☰</button>
        <button class="toggle-theme" id="themeToggle">☀️</button>
    </div>
</header>

<div class="main-container">
    <!-- Levý panel -->
    <aside class="panel" id="leftPanel">
        <h3 class="section-title">Navigace</h3>
        <a href="/moduly/level_01/novinky/" class="nav-item">Novinky</a>
        <a href="/moduly/level_01/pribehy/" class="nav-item">Příběhy srdcařů</a>
        <a href="/moduly/level_01/tipy/" class="nav-item">Tipy & vzdělávání</a>
        <a href="/moduly/level_01/prilezitosti/" class="nav-item">Příležitosti</a>
        <a href="/moduly/level_00/chat/" class="nav-item">Mezinárodní chat</a>
        <a href="/moduly/level_01/zprafvy/" class="nav-item">Interní zprávy</a>
        <a href="/moduly/level_01/hry/mapa/" class="nav-item">Mapa systému</a>

        <h3 class="section-title">Hry & Zábava</h3>
        <a href="/moduly/level_01/hry/spolecne_pis/" class="nav-item">Společné psaní</a>
        <a href="/moduly/level_01/hry/pohadky/" class="nav-item">Psaní pohádek</a>
        <a href="/moduly/level_01/hry/basne/" class="nav-item">Společné básně</a>
        <a href="/moduly/level_01/hry/kvizy/" class="nav-item">Online kvízy</a>
        <a href="/moduly/level_01/hry/hadanka/" class="nav-item">Hádanka týdne</a>
        <a href="/moduly/level_01/hry/film/" class="nav-item">Filmový klub</a>
    </aside>

    <!-- Hlavní obsah -->
    <main class="main-content">
        <div class="profile-card">
            <?php if ($avatar_url): ?>
                <img src="<?= htmlspecialchars($avatar_url, ENT_QUOTES, 'UTF-8') ?>" alt="Avatar" class="avatar">
            <?php else: ?>
                <div class="avatar fallback"><?= mb_substr($current_user['jmeno'], 0, 1, 'UTF-8') ?></div>
            <?php endif; ?>
            <h2><?= htmlspecialchars($current_user['jmeno'], ENT_QUOTES, 'UTF-8') ?></h2>
            <p><?= htmlspecialchars($level_name, ENT_QUOTES, 'UTF-8') ?> — Level <?= (int)$current_user['level'] ?></p>
            <a href="/moduly/system/zmena_hesla/" class="btn btn-blue">Změnit heslo</a>
            <a href="/moduly/system/nahrat_foto/" class="btn btn-purple">Nahrát foto</a>
            <a href="/moduly/system/odhlaseni/" class="btn btn-purple">Odhlásit</a>

        <!-- === SPRÁVA OBSAHU – JEN PRO LEVEL 10 === -->
        <?php if ($current_user['level'] == 10): ?>

            <a href="/moduly/level_10/news/" class="btn btn-blue">Přidat novinku</a>
            <a href="/moduly/level_10/edit/" class="btn btn-purple">Správa textů</a>
            <a href="/moduly/level_00/chat/" class="btn btn-blue">Chat</a>
            <a href="/moduly/level_10/udelat/" class="btn btn-blue">Udelat</a>
            <a href="/moduly/level_10/edit/" class="btn btn-blue">EDIT</a>
            <a href="/moduly/level_10/crm/" class="btn btn-blue">CRM</a>

            <?php endif; ?>
        </div>



<!-- === TEXTOVÉ NÁSTROJE === -->
<?php if ($current_user['level'] == 9 || $current_user['level'] == 10): ?>
    <?php
    // Includujeme jednotlivé soubory
    include $_SERVER['DOCUMENT_ROOT'] . '/moduly/level_00/statistiky/index.php';
    ?>
<?php endif; ?>


        <!-- === MODULY PODLE LEVELŮ – ZDE NEJSOU === -->
        <!-- Vypnuté – jak požaduješ -->

    </main>

    <!-- Pravý panel -->
    <aside class="panel right-panel" id="rightPanel">
        <h3 class="section-title">Nástroje</h3>
        <a href="/moduly/level_10/nastaveni/" class="tool-item">Nastavení</a>
        <a href="/moduly/level_10/statistiky/" class="tool-item">Statistiky</a>
        <a href="/moduly/level_10/oznameni/" class="tool-item notification-badge">
            Upozornění
            <?php if ($notifications_count > 0): ?>
                <span class="badge"><?= (int)$notifications_count ?></span>
            <?php endif; ?>
        </a>
        <a href="/moduly/level_00/chat/" class="tool-item">Chat komunity</a>
        <a href="/moduly/level_10/grafy/" class="tool-item">Grafy</a>
        <a href="#" class="tool-item">Jazyk: ČZ</a>

        <!-- === MODULY PODLE ÚROVNĚ – V PRÁVÉM PANELU === -->
        <h3 class="section-title">Moduly podle úrovně</h3>

        <?php
        // Načti všechny levely 0–11
        $allModulesByLevel = [];
        for ($lvl = 0; $lvl <= 11; $lvl++) {
            $levelDir = $_SERVER['DOCUMENT_ROOT'] . '/moduly/level_' . str_pad($lvl, 2, '0', STR_PAD_LEFT);
            if (is_dir($levelDir)) {
                $items = scandir($levelDir);
                foreach ($items as $item) {
                    if ($item === '.' || $item === '..') continue;
                    $fullPath = $levelDir . '/' . $item;
                    if (is_dir($fullPath)) {
                        $indexPath = $fullPath . '/index.php';
                        if (file_exists($indexPath)) {
                            $folderName = $item;
                            $relUrl = '/moduly/level_' . str_pad($lvl, 2, '0', STR_PAD_LEFT) . '/' . $folderName . '/';
                            $displayName = ucwords(str_replace(['_', '-'], ' ', $folderName));
                            $allModulesByLevel[$lvl][] = ['name' => $displayName, 'url' => $relUrl];
                        }
                    }
                }
            }
        }

        // Zobraz jen vybrané levely
        $showLevels = [0, 1, 7, 9, 10];
        foreach ($showLevels as $lvl) {
            if (!isset($allModulesByLevel[$lvl]) || empty($allModulesByLevel[$lvl])) continue;

            echo '<div style="margin-top: 15px;">';
            echo '<strong style="color: #0066ff; background: #1a1a1a; padding: 4px 8px; border-radius: 4px; display: inline-block; font-size: 0.9em;">Úroveň ' . (int)$lvl . '</strong>';
            echo '<div style="display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px;">';

            foreach ($allModulesByLevel[$lvl] as $mod) {
                echo '<a href="' . htmlspecialchars($mod['url']) . '" class="tool-item" style="padding: 5px 10px; font-size: 0.85em; min-width: auto;">' . htmlspecialchars($mod['name']) . '</a>';
            }

            echo '</div>';
            echo '</div>';
        }
        ?>
    </aside>
</div>

<footer>
    <p><a href="/moduly/system/kontakt/">Kontakt</a> | <a href="/moduly/system/gdpr.htm">GDPR</a> | <a href="/moduly/system/cookies.htm">Cookies</a></p>
    <p>© 2025 Nadační fond 414 | Všechna práva vyhrazena</p>
</footer>

<script>
    const themeToggle = document.getElementById('themeToggle');
    const body = document.body;

    const savedTheme = localStorage.getItem('theme') || 'dark';
    if (savedTheme === 'light') {
        body.classList.remove('dark-mode');
        body.classList.add('light-mode');
        themeToggle.textContent = '🌙';
    } else {
        body.classList.add('dark-mode');
        themeToggle.textContent = '☀️';
    }

    themeToggle.addEventListener('click', () => {
        body.classList.toggle('light-mode');
        body.classList.toggle('dark-mode');
        const isLight = body.classList.contains('light-mode');
        localStorage.setItem('theme', isLight ? 'light' : 'dark');
        themeToggle.textContent = isLight ? '🌙' : '☀️';
    });

    document.getElementById('toggleLeft')?.addEventListener('click', () => {
        document.getElementById('leftPanel')?.classList.toggle('active');
    });

    document.addEventListener('click', (e) => {
        const leftPanel = document.getElementById('leftPanel');
        if (window.innerWidth <= 900 && leftPanel?.classList.contains('active')) {
            if (!leftPanel.contains(e.target) && e.target.id !== 'toggleLeft') {
                leftPanel.classList.remove('active');
            }
        }
    });
</script>

</body>
</html>