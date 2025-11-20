<?php
/*
  Název modulu: Přehled pro správce
  Účel: Reálný přehled pro super administrátory (level 10) – ostrý provoz
  Přístup pouze pro: Level 10!!!
  Závislosti:
    - /config/config.php (DB připojení)
    - /css/global.css (vzhled)
    - Google Analytics (G0Y540HBY5B)
  Použití:
    - Samostatně: přímo v prohlížeči
    - Jako modul: define('MODUL', true); include 'prehled_spravce.php';
*/

session_start();

function redirect($path) {
    header('Location: ' . $path);
    exit;
}

// === Kontrola relace ===
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    session_destroy();
    redirect('/login/');
}

// Místo použití $_SESSION['stav'] použijeme level
if (!isset($_SESSION['level']) || $_SESSION['level'] < 10) {
    redirect('/profil/');
}

// === Načtení konfigurace ===
$config_path = $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';
if (!file_exists($config_path)) {
    error_log('CRIT: Chybí config.php');
    session_destroy();
    redirect('/login/');
}
require $config_path;

if (!isset($pdo) || !$pdo instanceof PDO) {
    error_log('CRIT: Chybí platné DB připojení');
    session_destroy();
    redirect('/login/');
}

// === Kontrola uživatele v DB ===
try {
    if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
        throw new Exception('Neplatné user_id');
    }

    $stmt = $pdo->prepare("SELECT id, level FROM uzivatele WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        throw new Exception('Uživatel neexistuje');
    }

    $_SESSION['level'] = (int)$user['level'];

    if ($_SESSION['level'] < 10) {
        throw new Exception('Nedostatečná oprávnění');
    }
} catch (Exception $e) {
    error_log('AUTH ERROR: ' . $e->getMessage());
    session_destroy();
    redirect('/login/');
}

// === Načtení reálných dat ===

// Počet schválených členů (level >= 2)
$stmt = $pdo->query("SELECT COUNT(*) FROM uzivatele WHERE level >= 2");
$pocet_clenu = (int)$stmt->fetchColumn();

// Aktivní projekty (dokumenty) – zkontrolujte, zda tabulka `dokumenty` existuje
$stmt = $pdo->query("SELECT COUNT(*) FROM dokumenty");
$aktivni_projekty = (int)$stmt->fetchColumn();

// Statistiky podle úrovní
$statistiky_urovni = [];
$stmt = $pdo->query("
    SELECT l.nazev, COUNT(u.id) AS pocet
    FROM levely_nazvy l
    LEFT JOIN uzivatele u ON l.level = u.level
    GROUP BY l.level, l.nazev
    ORDER BY l.level ASC
");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $statistiky_urovni[] = $row;
}

// Poslední schválení uživatelé (max 3) – používáme `date` místo `datum_registrace`
$posledni_uzivatele = [];
$stmt = $pdo->query("
    SELECT jmeno, level, date
    FROM uzivatele
    WHERE level >= 2
    ORDER BY date DESC
    LIMIT 3
");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $posledni_uzivatele[] = $row;
}

// === Debug výstup (pouze pro level 10 + ?debug=1) ===
$show_debug = ($_SESSION['level'] >= 10 && isset($_GET['debug']));

// === Výstup – modulární režim ===
if (defined('MODUL')) {
    echo '<link rel="stylesheet" href="/css/global.css">';

    echo '<h1 class="module-title-inline">';
    echo '<span class="module-icon">👥</span>';
    echo '<span class="module-title-text">' . htmlspecialchars('Přehled pro správce', ENT_QUOTES, 'UTF-8') . '</span>';
    echo '</h1>';

    if ($show_debug) {
        echo '<div class="debug-panel" style="background:#2d2d2d; color:#fff; padding:10px; margin:10px 0; font-family:monospace; font-size:12px; border-radius:4px;">';
        echo '<strong>DEBUG: Reálná data z DB</strong><br>';
        echo 'Počet členů: ' . $pocet_clenu . '<br>';
        echo 'Aktivní projekty: ' . $aktivni_projekty . '<br>';
        echo 'Statistiky úrovní: ' . count($statistiky_urovni) . ' položek<br>';
        echo 'Poslední uživatelé: ' . count($posledni_uzivatele) . ' záznamů<br>';
        echo 'Režim: MODUL<br>';
        echo '</div>';
    }

    echo '<h2>' . htmlspecialchars('Rychlý přehled', ENT_QUOTES, 'UTF-8') . '</h2>';
    echo '<ul>';
    echo '<li><strong>' . htmlspecialchars('Počet členů:', ENT_QUOTES, 'UTF-8') . '</strong> ' . htmlspecialchars($pocet_clenu, ENT_QUOTES, 'UTF-8') . '</li>';
    echo '<li><strong>' . htmlspecialchars('Aktivní projekty:', ENT_QUOTES, 'UTF-8') . '</strong> ' . htmlspecialchars($aktivni_projekty, ENT_QUOTES, 'UTF-8') . '</li>';
    echo '</ul>';

    echo '<h2>' . htmlspecialchars('Statistiky podle úrovní', ENT_QUOTES, 'UTF-8') . '</h2>';
    echo '<ul>';
    foreach ($statistiky_urovni as $stat) {
        echo '<li><strong>' . htmlspecialchars($stat['nazev'], ENT_QUOTES, 'UTF-8') . ':</strong> ' . htmlspecialchars($stat['pocet'], ENT_QUOTES, 'UTF-8') . '</li>';
    }
    echo '</ul>';

    echo '<h2>' . htmlspecialchars('Poslední schválení uživatelé', ENT_QUOTES, 'UTF-8') . '</h2>';
    echo '<ul>';
    foreach ($posledni_uzivatele as $uziv) {
        echo '<li>' . htmlspecialchars($uziv['jmeno'], ENT_QUOTES, 'UTF-8') . ' (' . htmlspecialchars($uziv['level'], ENT_QUOTES, 'UTF-8') . ') – ' . htmlspecialchars(date('j.n.Y', strtotime($uziv['date'])), ENT_QUOTES, 'UTF-8') . '</li>';
    }
    echo '</ul>';

    echo '<footer><p>&copy; 2025 Nadační fond 414 | Všechna práva vyhrazena</p></footer>';
    return;
}

// === Samostatný režim ===
?>
<!DOCTYPE html>
<html lang="cs">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Přehled pro správce</title>
  <link rel="stylesheet" href="/css/global.css">

  <!-- Google Analytics -->
  <script async src="https://www.googletagmanager.com/gtag/js?id=G0Y540HBY5B"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', 'G0Y540HBY5B');
  </script>

  <!-- Dark/Light theme -->
  <script>
    (function() {
      const saved = localStorage.getItem('adminDarkMode');
      const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
      const useDark = (saved === 'true' || (saved === null && systemPrefersDark));
      document.documentElement.className = useDark ? 'theme-dark' : '';
    })();
  </script>
</head>
<body>
  <?php if ($show_debug): ?>
    <div class="debug-panel" style="background:#2d2d2d; color:#fff; padding:10px; margin-bottom:16px; font-family:monospace; font-size:12px; border-radius:4px;">
      <strong>DEBUG: Reálná data z DB</strong><br>
      Počet členů: <?php echo $pocet_clenu; ?><br>
      Aktivní projekty: <?php echo $aktivni_projekty; ?><br>
      Statistiky úrovní: <?php echo count($statistiky_urovni); ?> položek<br>
      Poslední uživatelé: <?php echo count($posledni_uzivatele); ?> záznamů<br>
      Režim: SAMOSTATNÝ<br>
      Tmavý režim: <span id="theme-indicator">načítá se...</span>
      <script>document.getElementById('theme-indicator').textContent = document.documentElement.className.includes('theme-dark') ? 'aktivní' : 'vypnutý';</script>
    </div>
  <?php endif; ?>

  <main>
    <h1 class="module-title-inline">
      <span class="module-icon">👥</span>
      <span class="module-title-text"><?php echo htmlspecialchars('Přehled pro správce', ENT_QUOTES, 'UTF-8'); ?></span>
    </h1>

    <h2><?php echo htmlspecialchars('Rychlý přehled', ENT_QUOTES, 'UTF-8'); ?></h2>
    <ul>
      <li><strong><?php echo htmlspecialchars('Počet členů:', ENT_QUOTES, 'UTF-8'); ?></strong> <?php echo htmlspecialchars($pocet_clenu, ENT_QUOTES, 'UTF-8'); ?></li>
      <li><strong><?php echo htmlspecialchars('Aktivní projekty:', ENT_QUOTES, 'UTF-8'); ?></strong> <?php echo htmlspecialchars($aktivni_projekty, ENT_QUOTES, 'UTF-8'); ?></li>
    </ul>

    <h2><?php echo htmlspecialchars('Statistiky podle úrovní', ENT_QUOTES, 'UTF-8'); ?></h2>
    <ul>
      <?php foreach ($statistiky_urovni as $stat): ?>
        <li><strong><?php echo htmlspecialchars($stat['nazev'], ENT_QUOTES, 'UTF-8'); ?>:</strong> <?php echo htmlspecialchars($stat['pocet'], ENT_QUOTES, 'UTF-8'); ?></li>
      <?php endforeach; ?>
    </ul>

    <h2><?php echo htmlspecialchars('Poslední schválení uživatelé', ENT_QUOTES, 'UTF-8'); ?></h2>
    <ul>
      <?php foreach ($posledni_uzivatele as $uziv): ?>
        <li><?php echo htmlspecialchars($uziv['jmeno'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($uziv['level'], ENT_QUOTES, 'UTF-8'); ?>) – <?php echo htmlspecialchars(date('j.n.Y', strtotime($uziv['date'])), ENT_QUOTES, 'UTF-8'); ?></li>
      <?php endforeach; ?>
    </ul>

    <footer>
      <p>&copy; 2025 Nadační fond 414 | Všechna práva vyhrazena</p>
    </footer>
  </main>
</body>
</html>