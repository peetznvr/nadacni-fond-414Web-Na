<?php
/**
 * Název modulu: Správa uživatelů + Záloha DB
 * Účel: Seznam uživatelů s možností změny levelu a zálohou celé databáze.
 * Přístup pouze pro: Level 10!!!
 * Závislosti:
 *    /config/config.php (DB připojení)
 *    /css/global.css (vzhled)
 *    Google Analytics (G0Y540HBY5B)
 * Použití:
 *    Samostatně: přímo v prohlížeči
 *    Jako modul: define('MODUL', true); include '...';
 */

session_start();

// === KONTROLA PŘÍSTUPU ===
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true ||
    !isset($_SESSION['stav']) || $_SESSION['stav'] !== 'schvaleny' ||
    !isset($_SESSION['level']) || $_SESSION['level'] !== 10 ||
    !isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {

    if (!defined('MODUL')) {
        if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
            header('Location: /prihlaseni.php');
        } elseif (!isset($_SESSION['stav']) || $_SESSION['stav'] !== 'schvaleny') {
            header('Location: /system/cekani/');
        } else {
            header('Location: /profil/');
        }
        exit;
    } else {
        echo '<p class="alert error">❌ Nedostatečná oprávnění.</p>';
        return;
    }
}

// === NAČTENÍ KONFIGURACE ===
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

// Ověření existence uživatele
try {
    $stmt = $pdo->prepare("SELECT id FROM uzivatele WHERE id = ? AND stav = 'schvaleny' AND level = 10");
    $stmt->execute([$_SESSION['user_id']]);
    if (!$stmt->fetch()) {
        session_destroy();
        if (!defined('MODUL')) {
            header('Location: /prihlaseni.php');
            exit;
        } else {
            echo '<p class="alert error">❌ Účet nebyl nalezen.</p>';
            return;
        }
    }
} catch (PDOException $e) {
    if (!defined('MODUL')) {
        die('<p class="alert error">❌ Chyba ověření uživatele.</p>');
    } else {
        echo '<p class="alert error">❌ Chyba ověření uživatele.</p>';
        return;
    }
}

// === CESTA PRO ZÁLOHY ===
$backupDir = $_SERVER['DOCUMENT_ROOT'] . '/mysql/';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}
if (!is_writable($backupDir)) {
    $backupError = "❌ Adresář $backupDir není zapisovatelný.";
}

// === ZPRACOVÁNÍ AKCÍ ===
$message = '';
$error = '';

// Změna levelu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_level') {
    $email = trim($_POST['email'] ?? '');
    $newLevel = (int)($_POST['level'] ?? -1);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "❌ Neplatný e-mail.";
    } elseif ($newLevel < 0 || $newLevel > 100) {
        $error = "❌ Level musí být mezi 0 a 100.";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE uzivatele SET level = ? WHERE email = ?");
            $stmt->execute([$newLevel, $email]);
            if ($stmt->rowCount() > 0) {
                $message = "✅ Level uživatele <strong>" . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . "</strong> byl nastaven na $newLevel.";
            } else {
                $error = "❌ Uživatel s tímto e-mailem neexistuje.";
            }
        } catch (PDOException $e) {
            $error = "❌ Chyba: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        }
    }
}

// Záloha DB
if (isset($_GET['action']) && $_GET['action'] === 'backup') {
    if (!empty($backupError)) {
        $error = $backupError;
    } else {
        try {
            $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            $output = "-- MySQL dump\n-- Dumped on " . date("Y-m-d H:i:s") . "\n\nSET NAMES utf8mb4;\n\n";

            foreach ($tables as $tbl) {
                $create = $pdo->query("SHOW CREATE TABLE `$tbl`")->fetch();
                $output .= $create[1] . ";\n\n";

                $data = $pdo->query("SELECT * FROM `$tbl`");
                if ($data->rowCount() > 0) {
                    $rows = [];
                    while ($row = $data->fetch(PDO::FETCH_NUM)) {
                        $escaped = array_map(function($val) {
                            return $val === null ? 'NULL' : "'" . addslashes($val) . "'";
                        }, $row);
                        $rows[] = '(' . implode(', ', $escaped) . ')';
                    }
                    $output .= "INSERT INTO `$tbl` VALUES\n" . implode(",\n", $rows) . ";\n\n";
                }
            }

            $filename = 'backup_' . date("Y_m_d_H_i_s") . '.sql';
            file_put_contents($backupDir . $filename, $output);
            $message = "✅ Záloha dokončena: <strong>" . htmlspecialchars($filename, ENT_QUOTES, 'UTF-8') . "</strong>";
        } catch (PDOException $e) {
            $error = "❌ Chyba při záloze: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        }
    }
}

// === NAČTENÍ UŽIVATELŮ ===
try {
    $stmt = $pdo->query("SELECT id, jmeno, email, level, stav FROM uzivatele ORDER BY level DESC, jmeno ASC");
    $uzivatele = $stmt->fetchAll();
} catch (PDOException $e) {
    $uzivatele = [];
    if (!$error) {
        $error = "❌ Chyba načítání uživatelů: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    }
}

// === HTML VÝSTUP ===
if (!defined('MODUL')): ?>
<!DOCTYPE html>
<html lang="cs" id="html-root">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Správa uživatelů — Nadační fond 414</title>
    <link rel="stylesheet" href="/css/global.css">
    <!-- Google Analytics -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G0Y540HBY5B"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'G0Y540HBY5B');

        document.addEventListener('DOMContentLoaded', () => {
            const saved = localStorage.getItem('adminDarkMode');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.getElementById('html-root').className = (saved === 'true' || (saved === null && prefersDark))
                ? 'themedark'
                : 'themelight';
        });
    </script>
</head>
<body>
<?php endif; ?>

<div class="container user-management-module">

    <?php if (!defined('MODUL')): ?>
        <h1>👥 Správa uživatelů</h1>
        <p><a href="/profil.php" class="btn btn-back">← Zpět na profil</a></p>

        <!-- Tlačítko zálohy -->
        <div class="mb-4">
            <a href="?action=backup" class="btn btn-primary" onclick="return confirm('Opravdu vytvořit zálohu celé databáze?')">
                💾 Zálohovat celou DB
            </a>
        </div>
    <?php endif; ?>

    <!-- NOTIFIKACE -->
    <?php if ($message): ?><div class="alert success"><?= $message ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert error"><?= $error ?></div><?php endif; ?>

    <!-- Tabulka uživatelů -->
    <table class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Jméno</th>
                <th>E-mail</th>
                <th>Level</th>
                <th>Stav</th>
                <th>Akce</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($uzivatele)): ?>
                <?php foreach ($uzivatele as $uzivatel): ?>
                <tr class="<?= $uzivatel['level'] >= 10 ? 'admin-row' : '' ?>">
                    <td><?= htmlspecialchars($uzivatel['id'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($uzivatel['jmeno'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($uzivatel['email'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><strong><?= (int)$uzivatel['level'] ?></strong></td>
                    <td class="<?= $uzivatel['stav'] === 'schvaleny' ? 'status-approved' : 'status-pending' ?>">
                        <?= htmlspecialchars($uzivatel['stav'], ENT_QUOTES, 'UTF-8') ?>
                    </td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="change_level">
                            <input type="hidden" name="email" value="<?= htmlspecialchars($uzivatel['email'], ENT_QUOTES, 'UTF-8') ?>">
                            <input type="number" name="level" value="<?= (int)$uzivatel['level'] ?>" min="0" max="100" style="width:60px; margin-right:5px;">
                            <button type="submit" class="btn-save" title="Uložit nový level">💾</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="6">Žádní uživatelé.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

</div>

<?php if (!defined('MODUL')): ?>
</body>
</html>
<?php endif; ?>