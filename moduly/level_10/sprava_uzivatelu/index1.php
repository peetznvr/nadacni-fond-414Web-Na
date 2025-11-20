<?php
session_start();
session_save_path('/www/session/');

// Admin pruh
include $_SERVER['DOCUMENT_ROOT'] . '/profil/moduly/pruh_admin.php';

// Kontrola přístupu
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    header('Location: /prihlaseni.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}
if (!isset($_SESSION['level']) || $_SESSION['level'] < 10) {
    header('Location: /profil/?error=Nejsou%20V%C3%A1m%20povolen%C3%A1%20administr%C3%A1torsk%C3%A1%20pr%C3%A1va.');
    exit;
}

// Připojení k DB
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';
if (!isset($pdo) || !$pdo instanceof PDO) {
    die('<p style="color:red; text-align:center; margin-top:50px;">❌ Chyba: Proměnná $pdo není k dispozici.</p>');
}

$message = $_GET['msg'] ?? '';
$error = $_GET['error'] ?? '';

// === ZPRACOVÁNÍ AKCÍ UŽIVATELŮ ===
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['email'])) {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        $email = $_POST['email'];

        $stmt = $pdo->prepare("SELECT jmeno, email, stav, level FROM uzivatele WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            $error = "Uživatel nenalezen.";
        } else {
            if ($action === 'approve') {
                $stmt = $pdo->prepare("UPDATE uzivatele SET stav = 'schvaleny', level = 1 WHERE email = ?");
                $stmt->execute([$email]);

                $to = $user['email'];
                $subject = "Vítejte v Nadačním fondu 414!";
                $body = "Dobrý den, " . $user['jmeno'] . ",\n\nvaše registrace byla schválena. Nyní máte plný přístup k profilu a službám Nadačního fondu 414.\n\nS přáním pěkného dne,\nTým Nadačního fondu 414";
                $headers = "From: info@nadačnifond414.cz\r\nReply-To: info@nadačnifond414.cz\r\nContent-Type: text/plain; charset=UTF-8";
                mail($to, $subject, $body, $headers);

                $message = "✅ Schválen: " . htmlspecialchars($user['jmeno']);
            } elseif ($action === 'reject') {
                $stmt = $pdo->prepare("DELETE FROM uzivatele WHERE email = ?");
                $stmt->execute([$email]);
                $message = "❌ Odmítnut: " . htmlspecialchars($user['jmeno']);
            } elseif ($action === 'revoke_approval') {
                $stmt = $pdo->prepare("UPDATE uzivatele SET stav = 'nechvaleny' WHERE email = ?");
                $stmt->execute([$email]);

                $to = $user['email'];
                $subject = "Vaše schválení bylo odebráno";
                $body = "Dobrý den, " . $user['jmeno'] . ",\n\nvaše schválení v Nadačním fondu 414 bylo administrátorem zrušeno. Pokud se domníváte, že se jedná o omyl, kontaktujte nás prosím.\n\nS přáním pěkného dne,\nTým Nadačního fondu 414";
                $headers = "From: info@nadačnifond414.cz\r\nReply-To: info@nadačnifond414.cz\r\nContent-Type: text/plain; charset=UTF-8";
                mail($to, $subject, $body, $headers);

                $message = "↩️ Schválení odebráno: " . htmlspecialchars($user['jmeno']);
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

// Načtení dat
$stmt = $pdo->query("SELECT id, jmeno, email, pohlavi, misto, foto_path, stav, datum_registrace, level FROM uzivatele ORDER BY datum_registrace DESC");
$users = $stmt->fetchAll();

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

    <!-- 📊 GOOGLE ANALYTICS GA4 -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-0Y540HBY5B"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'G-0Y540HBY5B');
    </script>

    <!-- 📚 Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            margin: 0; padding: 15px; font-family: 'Inter', sans-serif;
            background: #121212; color: #e0e0e0;
        }
        .container { max-width: 100%; padding: 0; }
        h1, h2 {
            color: #fff; margin: 0 0 20px;
            border-bottom: 1px solid #333; padding-bottom: 10px;
        }
        .message, .error {
            padding: 10px; margin: 15px 0; border-radius: 6px; font-weight: 500;
        }
        .message { background: #2d3748; color: #68d391; border: 1px solid #68d391; }
        .error { background: #3a1a1a; color: #fc8181; border: 1px solid #fc8181; }
        table {
            width: 100%; border-collapse: collapse;
            background: #1e1e1e; margin: 20px 0;
            border-radius: 8px; overflow: hidden; border: 1px solid #333;
            table-layout: fixed;
        }
        th, td {
            padding: 10px 8px;
            text-align: left;
            border-bottom: 1px solid #333;
            font-size: 0.9em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        th {
            background: #2d2d2d; color: #bbb;
            text-transform: uppercase; font-weight: 600;
            font-size: 0.85em;
        }
        tr:last-child td { border-bottom: none; }
        .icon-btn {
            background: none; border: none; cursor: pointer;
            font-size: 18px; margin-right: 6px;
            color: #aaa; transition: color 0.2s;
        }
        .icon-btn:hover { opacity: 0.8; }
        .icon-approve:hover { color: #68d391; }
        .icon-reject:hover { color: #fc8181; }
        .icon-revoke:hover { color: #f6ad55; }
        .level-badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.8em;
            font-weight: 600;
        }
        .level-0 { background: #4a5568; color: #e2e8f0; }
        .level-1 { background: #48bb78; color: white; }
        .level-2 { background: #3182ce; color: white; }
        .level-3 { background: #805ad5; color: white; }
        .level-10 { background: #e53e3e; color: white; }
        .level-11 { background: #805ad5; color: white; }
        .section { margin: 30px 0; padding: 15px; background: #1e1e1e; border-radius: 8px; border: 1px solid #333; }
        .back-link {
            display: block; margin: 25px 0;
            color: #63b3ed; text-decoration: none; font-weight: 500;
        }
        .back-link:hover { text-decoration: underline; }

        @media (max-width: 768px) {
            th, td { padding: 8px 4px; font-size: 0.85em; }
            .icon-btn { margin-right: 4px; font-size: 16px; }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>👥 Správa uživatelů</h1>
    <p><a href="/admin/sprava_levelu.php">⭐ Přejít na správu levelů</a></p>

    <?php if ($message): ?><div class="message"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <!-- Čekají na schválení -->
    <div class="section">
        <h2>⏳ Čekají na schválení</h2>
        <?php
        $pending = array_filter($users, fn($u) => $u['stav'] === 'nechvaleny');
        if (!empty($pending)):
        ?>
            <table>
                <thead><tr><th>Jméno</th><th>E-mail</th><th>Město</th><th>Datum</th><th>Akce</th></tr></thead>
                <tbody>
                    <?php foreach ($pending as $user): ?>
                        <tr>
                            <td title="<?= htmlspecialchars($user['jmeno']) ?>"><?= htmlspecialchars($user['jmeno']) ?></td>
                            <td title="<?= htmlspecialchars($user['email']) ?>"><?= htmlspecialchars($user['email']) ?></td>
                            <td title="<?= htmlspecialchars($user['misto']) ?>"><?= htmlspecialchars($user['misto']) ?></td>
                            <td><?= date('d.m.Y H:i', strtotime($user['datum_registrace'])) ?></td>
                            <td>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Schválit?')">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="email" value="<?= htmlspecialchars($user['email']) ?>">
                                    <button type="submit" class="icon-btn icon-approve" title="Schválit uživatele">✅</button>
                                </form>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Odmítnout?')">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="email" value="<?= htmlspecialchars($user['email']) ?>">
                                    <button type="submit" class="icon-btn icon-reject" title="Odmítnout a smazat">❌</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="color:#95a5a6; font-style:italic;">📭 Žádní noví uživatelé čekají na schválení.</p>
        <?php endif; ?>
    </div>

    <!-- Schválení uživatelé -->
    <div class="section">
        <h2>✅ Schválení uživatelé</h2>
        <?php
        $approved = array_filter($users, fn($u) => $u['stav'] === 'schvaleny');
        if (!empty($approved)):
        ?>
            <table>
                <thead><tr><th>Jméno</th><th>E-mail</th><th>Město</th><th>Úroveň</th><th>Datum</th><th>Akce</th></tr></thead>
                <tbody>
                    <?php foreach ($approved as $user): ?>
                        <tr>
                            <td title="<?= htmlspecialchars($user['jmeno']) ?>"><?= htmlspecialchars($user['jmeno']) ?></td>
                            <td title="<?= htmlspecialchars($user['email']) ?>"><?= htmlspecialchars($user['email']) ?></td>
                            <td title="<?= htmlspecialchars($user['misto']) ?>"><?= htmlspecialchars($user['misto']) ?></td>
                            <td>
                                <span class="level-badge level-<?= (int)$user['level'] ?>" title="Úroveň <?= (int)$user['level'] ?>: <?= htmlspecialchars($levels_info[$user['level']] ?? 'Neznámý') ?>">
                                    <?= htmlspecialchars($levels_info[$user['level']] ?? 'Lvl ' . $user['level']) ?>
                                </span>
                            </td>
                            <td><?= date('d.m.Y H:i', strtotime($user['datum_registrace'])) ?></td>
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
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Opravdu odebrat schválení?')">
                                    <input type="hidden" name="action" value="revoke_approval">
                                    <input type="hidden" name="email" value="<?= htmlspecialchars($user['email']) ?>">
                                    <button type="submit" class="icon-btn icon-revoke" title="Odebrat schválení (vrátí do fronty)">↩️</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="color:#95a5a6; font-style:italic;">📭 Zatím nejsou schválení žádní uživatelé.</p>
        <?php endif; ?>
    </div>

    <a href="/profil/" class="back-link">← Zpět na profil</a>
</div>
</body>
</html>