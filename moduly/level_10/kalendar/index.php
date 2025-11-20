<?php
// ====================================================================================================
// FILE: /admin_kalendar.php
// ROLE: Admin nástroj pro přidávání a úpravu událostí — ukládá do /docs/txt/kalendar/*.txt
// DEPENDENCIES:
//   - $_SESSION['auth'] → musí být true
//   - $_SESSION['level'] → musí být >= 10
//   - Složka: /docs/txt/kalendar/ → vytvoří se automaticky v DOCUMENT_ROOT
//   - Google Analytics: G-0Y540HBY5B
//   - Admin pruh: vlastní statický HTML — kvůli zákazu přímého přístupu k /profil/moduly/pruh_admin.php
// ====================================================================================================

session_start();

// 🔐 Ověření přihlášení a oprávnění
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    header('Location: /prihlaseni.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}
if (!isset($_SESSION['level']) || $_SESSION['level'] < 10) {
    header('Location: /profil/?error=Nejsou%20V%C3%A1m%20povolen%C3%A1%20administr%C3%A1torsk%C3%A1%20pr%C3%A1va.');
    exit;
}

// 📁 Cílová složka — vytvoří se automaticky
$calendar_dir = $_SERVER['DOCUMENT_ROOT'] . '/docs/txt/kalendar/';

$message = '';
$error = '';

// 🛠️ Zajisti existenci složky
if (!is_dir($calendar_dir)) {
    if (!mkdir($calendar_dir, 0755, true)) {
        $error = "❌ Nepodařilo se vytvořit složku kalendáře. Zkontrolujte oprávnění adresáře „" . dirname($calendar_dir) . "“.";
        error_log("Nelze vytvořit složku: $calendar_dir");
    }
}

// ✍️ Zkontroluj zapisovatelnost
if (is_dir($calendar_dir) && !is_writable($calendar_dir)) {
    $error = "❌ Složka kalendáře není zapisovatelná. Nastavte chmod 755 nebo 775 na: „/docs/txt/kalendar/“.";
    error_log("Složka není zapisovatelná: $calendar_dir");
}

// ▼ ZPRACOVÁNÍ ULOŽENÍ UDÁLOSTI ▼
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_event'])) {
    $title = trim($_POST['title'] ?? '');
    $date = trim($_POST['date'] ?? '');
    $time = trim($_POST['time'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (empty($title) || empty($date)) {
        $error = "Název a datum jsou povinné.";
    } else {
        // Vyčistíme název pro název souboru
        $clean_title = preg_replace('/[^a-zA-Z0-9áéíóúýčďěňřšťž]/u', '_', $title);
        $clean_title = strtolower(substr($clean_title, 0, 50));
        $timestamp = date('Y_m_d_H_i', strtotime($date . ' ' . ($time ?: '00:00')));
        $filename = "{$timestamp}_{$clean_title}.txt";

        $content = "Název: {$title}\n";
        $content .= "Datum: {$date}\n";
        $content .= "Čas: {$time}\n";
        $content .= "Místo: {$location}\n";
        $content .= "\n";
        $content .= "{$description}";

        $full_filepath = $calendar_dir . $filename;

        if (file_put_contents($full_filepath, $content, LOCK_EX)) {
            $message = "✅ Událost „" . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "“ byla uložena jako: <code>" . htmlspecialchars($filename, ENT_QUOTES, 'UTF-8') . "</code>";
        } else {
            $error = "❌ Nepodařilo se uložit soubor. Zkontrolujte cestu a oprávnění: <code>" . htmlspecialchars($calendar_dir, ENT_QUOTES, 'UTF-8') . "</code>";
            error_log("Selhal zápis souboru: $full_filepath");
        }
    }
}

// ▼ SMAZÁNÍ UDÁLOSTI ▼
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_file'])) {
    $file_to_delete = basename($_POST['delete_file']); // Zabezpečení proti ../
    $filepath = $calendar_dir . $file_to_delete;

    // Extra bezpečnost: soubor musí být uvnitř $calendar_dir
    if (file_exists($filepath) && strpos(realpath($filepath), realpath($calendar_dir)) === 0) {
        if (unlink($filepath)) {
            $message = "✅ Soubor „" . htmlspecialchars($file_to_delete, ENT_QUOTES, 'UTF-8') . "“ byl smazán.";
        } else {
            $error = "❌ Nepodařilo se smazat soubor. Zkontrolujte oprávnění.";
        }
    } else {
        $error = "❌ Neplatný soubor nebo bezpečnostní porušení.";
    }

    // Přesměrování pro vyčištění POST
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// ▼ NAČTENÍ SEZNAMU UDÁLOSTÍ ▼
$events = [];
if (is_dir($calendar_dir)) {
    $files = scandir($calendar_dir);
    foreach ($files as $file) {
        if ($file === '.' || $file === '..' || pathinfo($file, PATHINFO_EXTENSION) !== 'txt') continue;
        $filepath = $calendar_dir . $file;
        $content = file_get_contents($filepath);
        $lines = explode("\n", $content);
        $event = [
            'filename' => $file,
            'title' => '',
            'date' => '',
            'time' => '',
            'location' => '',
            'description' => ''
        ];
        foreach ($lines as $line) {
            $line = trim($line);
            if (strpos($line, 'Název:') === 0) $event['title'] = trim(substr($line, 6));
            elseif (strpos($line, 'Datum:') === 0) $event['date'] = trim(substr($line, 6));
            elseif (strpos($line, 'Čas:') === 0) $event['time'] = trim(substr($line, 4));
            elseif (strpos($line, 'Místo:') === 0) $event['location'] = trim(substr($line, 6));
            else $event['description'] .= $line . "\n";
        }
        $event['description'] = trim($event['description']);
        $events[] = $event;
    }
}

// Seřazení od nejbližších událostí
usort($events, function($a, $b) {
    return strcmp($b['date'], $a['date']) ?: strcmp($b['time'], $a['time']);
});
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Kalendář — Nadační fond 414</title>
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-0Y540HBY5B"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'G-0Y540HBY5B');
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { margin: 0; padding: 30px; font-family: 'Inter', sans-serif; background: #121212; color: #e0e0e0; }
        h1, h2 { color: #ffffff; margin: 0 0 20px; font-weight: 600; }
        h1 { font-size: 28px; border-bottom: 1px solid #333; padding-bottom: 10px; }
        h2 { font-size: 22px; margin: 30px 0 15px; }
        .message { padding: 12px; border-radius: 6px; margin: 20px 0; background: #1a3a2a; color: #a0e0a0; border: 1px solid #2a5a3a; }
        .error { padding: 12px; border-radius: 6px; margin: 20px 0; background: #3a1a1a; color: #e0a0a0; border: 1px solid #5a2a2a; }
        .form-container { background: #1e1e1e; padding: 25px; border-radius: 8px; border: 1px solid #333; margin: 20px 0; }
        label { display: block; margin: 15px 0 5px; color: #cccccc; font-weight: 500; }
        input, textarea { width: 100%; padding: 12px; margin: 5px 0; border: 1px solid #444; border-radius: 6px; background: #2d2d2d; color: white; font-family: 'Inter', sans-serif; }
        .btn-submit { padding: 12px 25px; background: #3498db; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; margin-top: 15px; }
        .btn-submit:hover { background: #2980b9; }
        table { width: 100%; border-collapse: collapse; background: #1e1e1e; margin: 20px 0; border-radius: 8px; overflow: hidden; border: 1px solid #333; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #333; }
        th { background: #2a2a2a; color: #ffffff; font-weight: 600; font-size: 13px; text-transform: uppercase; }
        td { color: #cccccc; }
        tr:hover { background-color: #2d2d2d; }
        .btn-delete { background: #e74c3c; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 13px; }
        .btn-delete:hover { background: #c0392b; }
        .back-link { display: block; margin-top: 40px; color: #63b3ed; text-decoration: none; font-weight: 500; }
        .back-link:hover { text-decoration: underline; }
        .admin-bar {
            background: #2c3e50;
            padding: 15px;
            color: white;
            margin-bottom: 30px;
            border-radius: 8px;
            display: flex;
            gap: 20px;
            align-items: center;
            flex-wrap: wrap;
        }
        .admin-bar a {
            color: #63b3ed;
            text-decoration: none;
            font-weight: 500;
        }
        .admin-bar a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <!-- ✅ VLASTNÍ ADMIN PRUH — BEZ INCLUDOVÁNÍ ZAKÁZANÉHO MODULU -->
    <div class="admin-bar">
        <strong>🛠️ Admin Panel</strong>
        <a href="/admin_dashboard.php">Dashboard</a>
        <a href="/admin_kalendar.php">Kalendář</a>
        <a href="/odhlaseni.php" style="color: #e74c3c;">Odhlásit se</a>
    </div>

    <h1>🖥️ Admin Kalendář</h1>

    <?php if ($message): ?><div class="message"><?= $message ?></div><?php endif; ?>
    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <div class="form-container">
        <h2>➕ Přidat novou událost</h2>
        <form method="POST">
            <label for="title">Název události *</label>
            <input type="text" id="title" name="title" required placeholder="Např. Setkání srdcárů">

            <label for="date">Datum *</label>
            <input type="date" id="date" name="date" required>

            <label for="time">Čas (volitelné)</label>
            <input type="time" id="time" name="time">

            <label for="location">Místo konání</label>
            <input type="text" id="location" name="location" placeholder="Např. Komunitní dům, Vrchlabí">

            <label for="description">Popis</label>
            <textarea id="description" name="description" rows="6" placeholder="Podrobný popis události..."></textarea>

            <button type="submit" name="save_event" class="btn-submit">Uložit událost</button>
        </form>
    </div>

    <h2>📜 Seznam událostí</h2>

    <?php if (empty($events)): ?>
        <p style="color: #95a5a6; font-style: italic;">📭 Žádné události ještě nebyly vytvořeny.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Název</th><th>Datum</th><th>Čas</th><th>Místo</th><th>Soubor</th><th>Akce</th></tr></thead>
            <tbody>
                <?php foreach ($events as $event): ?>
                    <tr>
                        <td><?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($event['date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($event['time'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($event['location'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><code><?= htmlspecialchars($event['filename'], ENT_QUOTES, 'UTF-8') ?></code></td>
                        <td>
                            <a href="/docs/txt/kalendar/<?= urlencode($event['filename']) ?>" target="_blank" title="Stáhnout TXT">📥</a>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Opravdu chcete smazat tento soubor?')">
                                <input type="hidden" name="delete_file" value="<?= htmlspecialchars($event['filename'], ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="btn-delete">Smazat</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <a href="/admin_dashboard.php" class="back-link">← Zpět do Admin panelu</a>

</body>
</html>