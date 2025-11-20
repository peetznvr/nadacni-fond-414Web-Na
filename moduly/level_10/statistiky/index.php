<?php
/**
 * Statistiky – načítá data z databáze.
 * Pro: Administrátory (level >= 4)
 */

session_start();
include 'soubortrack.php';

// === Ověření přihlášení ===
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    header('Location: prihlaseni.php');
    exit;
}

if (!isset($_SESSION['level']) || $_SESSION['level'] < 4) {
    header('Location: profil.php');
    exit;
}

// 🔍 DEBUG REŽIM – ZOBRAZÍ DETAILY PRO VÝVOJÁŘE
$debugMode = true; // NASTAV NA false PO OPRAVĚ!

// === Načtení konfigurace DB ===
$configPath = $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';
if (!file_exists($configPath)) {
    error_log("Statistiky.php: Konfigurační soubor neexistuje: $configPath");
    if ($debugMode) {
        die("<div style='color:#ff6b6b; padding:20px; font-family:monospace; background:#1e1e1e;'>
            <strong>❌ CHYBA:</strong> Konfigurační soubor <code>" . htmlspecialchars($configPath) . "</code> nebyl nalezen.<br><br>
            <strong>💡 Řešení:</strong><br>
            - Ověř, že soubor existuje<br>
            - Zkontroluj cestu: " . htmlspecialchars($_SERVER['DOCUMENT_ROOT']) . "/config/config.php
        </div>");
    } else {
        die("<div style='color:#ff6b6b; padding:20px; font-family:Arial, sans-serif; background:#1e1e1e;'>
            Chyba systému. Kontaktujte správce.
        </div>");
    }
}

try {
    require $configPath;
} catch (Throwable $e) {
    error_log("Statistiky.php: Chyba při načítání konfigurace: " . $e->getMessage());
    if ($debugMode) {
        die("<div style='color:#ff6b6b; padding:20px; font-family:monospace; background:#1e1e1e;'>
            <strong>❌ CHYBA PŘI NAČTENÍ KONFIGURACE:</strong><br>
            " . htmlspecialchars($e->getMessage()) . "<br><br>
            Soubor: " . htmlspecialchars($e->getFile()) . " (řádek " . $e->getLine() . ")<br><br>
            <strong>💡 Řešení:</strong><br>
            - Ověř syntaxi config.php<br>
            - Zkontroluj, zda obsahuje proměnnou \$pdo
        </div>");
    } else {
        die("<div style='color:#ff6b6b; padding:20px; font-family:Arial, sans-serif; background:#1e1e1e;'>
            Chyba systému. Kontaktujte správce.
        </div>");
    }
}

// === Kontrola, že $pdo existuje ===
if (!isset($pdo) || !($pdo instanceof PDO)) {
    error_log("Statistiky.php: Proměnná \$pdo není platná instance PDO.");
    if ($debugMode) {
        die("<div style='color:#ff6b6b; padding:20px; font-family:monospace; background:#1e1e1e;'>
            <strong>❌ CHYBA:</strong> Proměnná <code>\$pdo</code> není platná instance třídy PDO.<br><br>
            <strong>💡 Řešení:</strong><br>
            - Ověř, že config.php vytváří \$pdo pomocí new PDO()<br>
            - Zkontroluj, zda je v config.php řádek: <code>\$pdo = new PDO(...)</code>
        </div>");
    } else {
        die("<div style='color:#ff6b6b; padding:20px; font-family:Arial, sans-serif; background:#1e1e1e;'>
            Chyba databázového připojení. Kontaktujte správce.
        </div>");
    }
}

// Nastavíme PDO do režimu výjimek (pro jistotu)
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

try {
    // 🧪 TESTOVACÍ DOTAZ – ověříme, zda tabulka existuje a dotaz funguje
    $stmt = $pdo->query("SELECT COUNT(*) FROM uzivatele WHERE level >= 1 LIMIT 1");
    $testResult = $stmt->fetchColumn();

    // Celkem srdcařů (level >= 1)
    $stmt = $pdo->query("SELECT COUNT(*) FROM uzivatele WHERE level >= 1");
    $total_srdcari = (int) $stmt->fetchColumn();

    // Schválení srdcaři (level > 1, např. 2 a výše = aktivní)
    // NEBO level = 1 je neaktivní (nepotvrzený), takže "schválení" = všichni s level >= 2
    // NEBO: level = 1 = aktivní, ale ne schválený, takže "schválení" = všichni s level >= 4
    // Zvolil jsem: Schválení = level >= 2 (tj. aktivní uživatelé)
    $stmt = $pdo->query("SELECT COUNT(*) FROM uzivatele WHERE level >= 2");
    $schvaleni_srdcari = (int) $stmt->fetchColumn();

    // Administrátoři (level >= 4)
    $stmt = $pdo->query("SELECT COUNT(*) FROM uzivatele WHERE level >= 4");
    $admini = (int) $stmt->fetchColumn();

    // Přihlášky čekající na schválení (level = 1)
    // V našem případě: level = 1 = "neaktivní", tedy čekající na schválení
    $stmt = $pdo->query("SELECT COUNT(*) FROM uzivatele WHERE level = 1");
    $ceka_na_schvaleni = (int) $stmt->fetchColumn();

    // Celkem přihlášek (level = 1)
    $total_prihlasky = $ceka_na_schvaleni;

    // Detailní seznam přihlášek (level = 1)
    $stmt = $pdo->query("
        SELECT 
            date AS datum,
            jmeno,
            email,
            level,
            poznamka AS oblast
        FROM uzivatele 
        WHERE level = 1 
        ORDER BY date DESC
    ");
    $prihlasky_decoded = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Statistiky.php – Chyba databáze: " . $e->getMessage());
    if ($debugMode) {
        die("<div style='color:#ff6b6b; padding:20px; font-family:monospace; background:#1e1e1e;'>
            <strong>❌ CHYBA DATABÁZE:</strong><br>
            Zpráva: " . htmlspecialchars($e->getMessage()) . "<br>
            SQLSTATE: " . htmlspecialchars($e->errorInfo[0] ?? 'N/A') . "<br>
            Kód ovladače: " . htmlspecialchars($e->errorInfo[1] ?? 'N/A') . "<br>
            Popis chyby: " . htmlspecialchars($e->errorInfo[2] ?? 'N/A') . "<br><br>
            <strong>💡 Možné příčiny:</strong><br>
            - Tabulka <code>uzivatele</code> neexistuje<br>
            - Sloupce mají špatné názvy<br>
            - Uživatel nemá práva ke čtení<br>
            - Databáze je nedostupná
        </div>");
    } else {
        die("<div style='color:#ff6b6b; padding:20px; font-family:Arial, sans-serif; background:#1e1e1e;'>
            Chyba při načítání statistik. Zkuste to později.
        </div>");
    }

} catch (Throwable $e) {
    error_log("Statistiky.php – Neočekávaná chyba: " . $e->getMessage());
    if ($debugMode) {
        die("<div style='color:#ff6b6b; padding:20px; font-family:monospace; background:#1e1e1e;'>
            <strong>❌ NEOČEKÁVANÁ CHYBA:</strong><br>
            Typ: " . get_class($e) . "<br>
            Zpráva: " . htmlspecialchars($e->getMessage()) . "<br>
            Soubor: " . htmlspecialchars($e->getFile()) . " (řádek " . $e->getLine() . ")<br><br>
            <strong>💡 Řešení:</strong><br>
            - Zkontroluj syntaxi PHP kódu<br>
            - Zkontroluj, zda máš dostatek paměti<br>
            - Zkontroluj logy serveru
        </div>");
    } else {
        die("<div style='color:#ff6b6b; padding:20px; font-family:Arial, sans-serif; background:#1e1e1e;'>
            Došlo k neočekávané chybě. Zkuste to později.
        </div>");
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📈 Statistiky — Nadační fond 414</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #121212;
            --card-bg: #1e1e1e;
            --text: #ffffff;
            --text-secondary: #cccccc;
            --accent: #3498db;
            --accent-hover: #2980b9;
            --border: #333333;
            --hover: #2d2d2d;
            --error: #e74c3c;
            --success: #2ecc71;
        }

        body {
            margin: 0;
            padding: 20px;
            font-family: 'Inter', sans-serif;
            background-color: var(--bg);
            color: var(--text);
            line-height: 1.6;
        }

        h1 {
            color: var(--accent);
            text-align: center;
            margin-bottom: 30px;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: var(--card-bg);
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.3);
            text-align: center;
            border: 1px solid var(--border);
            transition: transform 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.4);
        }

        .stat-card h3 {
            margin: 0 0 10px;
            font-size: 15px;
            color: var(--text-secondary);
            font-weight: 500;
        }

        .stat-value {
            font-size: 26px;
            font-weight: 700;
            color: var(--accent);
            margin: 0;
            letter-spacing: 0.5px;
        }

        .section {
            background: var(--card-bg);
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.3);
            border: 1px solid var(--border);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            background: var(--bg);
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--border);
            color: var(--text);
        }

        th {
            background: #2d2d2d;
            font-weight: 600;
            color: var(--text);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        tr:hover {
            background: var(--hover);
        }

        p {
            color: var(--text-secondary);
            margin: 10px 0;
        }

        .empty-message {
            text-align: center;
            padding: 20px;
            color: var(--text-secondary);
            font-style: italic;
        }
    </style>
</head>
<body>

    <h1>📈 Statistiky Nadačního fondu 414</h1>

    <div class="stats-grid">
        <div class="stat-card">
            <h3>Celkem srdcařů</h3>
            <p class="stat-value"><?= htmlspecialchars($total_srdcari, ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="stat-card">
            <h3>Schválených srdcařů</h3>
            <p class="stat-value"><?= htmlspecialchars($schvaleni_srdcari, ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="stat-card">
            <h3>Administrátorů</h3>
            <p class="stat-value"><?= htmlspecialchars($admini, ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="stat-card">
            <h3>Celkem přihlášek</h3>
            <p class="stat-value"><?= htmlspecialchars($total_prihlasky, ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="stat-card">
            <h3>Schválené přihlášky</h3>
            <p class="stat-value"><?= htmlspecialchars($schvaleni_srdcari, ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="stat-card">
            <h3>Čeká na schválení</h3>
            <p class="stat-value"><?= htmlspecialchars($ceka_na_schvaleni, ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </div>

    <div class="section">
        <h2>Detailní přehled přihlášek (level = 1)</h2>
        <?php if (!empty($prihlasky_decoded)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Datum</th>
                        <th>Jméno</th>
                        <th>E-mail</th>
                        <th>Level</th>
                        <th>Oblast pomoci</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($prihlasky_decoded as $prihlaska): ?>
                        <tr>
                            <td><?= htmlspecialchars($prihlaska['datum'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($prihlaska['jmeno'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($prihlaska['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($prihlaska['level'] ?? '1', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($prihlaska['oblast'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="empty-message">📭 Žádné přihlášky (level = 1).</p>
        <?php endif; ?>
    </div>

</body>
</html>