<?php
session_start();
session_save_path('/www/session/');
// Kontrola přihlášení
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    header('Location: /prihlaseni.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}
if (!isset($_SESSION['level']) || $_SESSION['level'] !== 10) {
    header('Location: /profil/?error=Nejsou%20V%C3%A1m%20povolen%C3%A1%20administr%C3%A1torsk%C3%A1%20pr%C3%A1va.');
    exit;
}
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';
if (!isset($pdo) || !$pdo instanceof PDO) {
    die('<p style="color:red; text-align:center; margin-top:50px;">❌ Chyba: Proměnná $pdo není k dispozici.</p>');
}
$message = $_GET['msg'] ?? '';
$error = $_GET['error'] ?? '';

// --- Logika zpracování POST požadavků ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['email'])) {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        $email = $_POST['email'];
        $stmt = $pdo->prepare("SELECT jmeno, email, level FROM uzivatele WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user) {
            $error = "Uživatel nenalezen.";
        } else {
            if ($action === 'approve') {
                // Pro jednoduchost, schválení nastaví level na 1 (Srdcař)
                $stmt = $pdo->prepare("UPDATE uzivatele SET level = 1 WHERE email = ?");
                $stmt->execute([$email]);
                $to = $user['email'];
                $subject = "Vítejte v Nadačním fondu 414!";
                $body = "Dobrý den, " . $user['jmeno'] . ",
vaše registrace byla schválena. Nyní máte plný přístup k profilu a službám Nadačního fondu 414.
S přáním pěkného dne,
Tým Nadačního fondu 414";
                $headers = "From: info@nadačnifond414.cz\r
Reply-To: info@nadačnifond414.cz\r
Content-Type: text/plain; charset=UTF-8";
                @mail($to, $subject, $body, $headers);
                $message = "✅ Schválen: " . htmlspecialchars($user['jmeno']);
            } elseif ($action === 'reject') {
                $stmt = $pdo->prepare("DELETE FROM uzivatele WHERE email = ?");
                $stmt->execute([$email]);
                $message = "❌ Odmítnut: " . htmlspecialchars($user['jmeno']);
            } elseif ($action === 'update_level') {
                $new_level = (int)($_POST['new_level'] ?? -1);
                if ($new_level < 0 || $new_level > 11) {
                    $error = "Neplatná úroveň.";
                } else {
                    $stmt = $pdo->prepare("UPDATE uzivatele SET level = ? WHERE email = ?");
                    $stmt->execute([$new_level, $email]);
                    $stmt_name = $pdo->prepare("SELECT nazev FROM levely_nazvy WHERE level = ?");
                    $stmt_name->execute([$new_level]);
                    $level_name = $stmt_name->fetchColumn() ?? "Úroveň $new_level";
                    $message = "✅ Level uživatele " . htmlspecialchars($user['jmeno']) . " změněn na: " . htmlspecialchars($level_name);
                }
            }
            if (!$error) {
                header("Location: " . $_SERVER['PHP_SELF'] . "?msg=" . urlencode($message));
                exit;
            }
        }
    }
}

// ⚠️ Načtení VŠECH uživatelů
$stmt = $pdo->query("SELECT id, jmeno, email, date, level FROM uzivatele ORDER BY date DESC");
$users = $stmt->fetchAll() ?: [];

$stmt_levels = $pdo->query("SELECT level, nazev FROM levely_nazvy ORDER BY level ASC");
$levels_info = [];
while ($row = $stmt_levels->fetch()) {
    $levels_info[$row['level']] = $row['nazev'];
}

?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Správa uživatelů</title>
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-0Y540HBY5B"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'G-0Y540HBY5B');
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css.css">
</head>
<body>
<div class="container">
    <h1>👥 Správa uživatelů</h1>
    <?php include $_SERVER['DOCUMENT_ROOT'] . '/moduly/level_10/sprava_tlacitka/index.php'; ?>
    <?php if ($message): ?><div class="message"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <div class="section">
        <h2>🌐 Všichni uživatelé (Celkem: <?= count($users) ?>)</h2>
        <?php
        if (!empty($users)):
        ?>
            <table>
                <thead><tr><th>Jméno</th><th>E-mail</th><th>Úroveň</th><th>Registrace</th><th>Akce</th></tr></thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td title="<?= htmlspecialchars($user['jmeno']) ?>"><?= htmlspecialchars($user['jmeno']) ?></td>
                            <td title="<?= htmlspecialchars($user['email']) ?>"><?= htmlspecialchars($user['email']) ?></td>
                            <td>
                                <span class="level-badge level-<?= (int)$user['level'] ?>" title="Úroveň <?= (int)$user['level'] ?>: <?= htmlspecialchars($levels_info[$user['level']] ?? 'Neznámý') ?>">
                                    <?= htmlspecialchars($levels_info[$user['level']] ?? 'Lvl ' . $user['level']) ?>
                                </span>
                            </td>
                            <td><?= date('d.m.Y H:i', strtotime($user['date'])) ?></td>
                            <td>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Změnit level?')">
                                    <input type="hidden" name="action" value="update_level">
                                    <input type="hidden" name="email" value="<?= htmlspecialchars($user['email']) ?>">
                                    <select name="new_level" style="font-size:11px; padding:1px 3px; margin-right:4px; background:#2d2d2d; color:#e0e0e0; border:1px solid #444;">
                                        <?php for ($lvl = 0; $lvl <= 11; $lvl++): ?>
                                            <option value="<?= $lvl ?>" <?= $user['level'] == $lvl ? 'selected' : '' ?>>
                                                <?= $lvl ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                    <button type="submit" class="icon-btn" title="Uložit novou úroveň">💾</button>
                                </form>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Opravdu Smazat uživatele: <?= htmlspecialchars($user['jmeno']) ?>? Tato akce je nevratná!')">
                                    <input type="hidden" name="action" value="reject"> 
                                    <input type="hidden" name="email" value="<?= htmlspecialchars($user['email']) ?>">
                                    <button type="submit" class="icon-btn icon-reject" title="Trvale smazat uživatele">🗑️</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="color:#95a5a6; font-style:italic;">📭 V databázi nejsou žádní uživatelé.</p>
        <?php endif; ?>
    </div>
    <a href="/profil/" class="back-link">← Zpět na profil</a>
</div>
</body>
</html>