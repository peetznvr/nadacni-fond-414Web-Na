<?php
session_start();

if (!isset($_SESSION['dobrovolnik']) || $_SESSION['dobrovolnik'] !== true) {
    header('Location: prihlaseni.php');
    exit;
}

if (!($_SESSION['schvalen'] ?? false)) {
    header('Location: cekani.php');
    exit;
}

// Načteme data
$events = json_decode(file_get_contents('akce.json'), true) ?: [];
$registrations = json_decode(file_get_contents('prihlaseni.json'), true) ?: [];

// Filtrujeme akce uživatele
$my_events = [];
foreach ($registrations as $reg) {
    if ($reg['volunteer'] === $_SESSION['jmeno']) {
        foreach ($events as $event) {
            if ($event['id'] === $reg['event_id']) {
                $my_events[] = [
                    'id' => $event['id'],
                    'name' => $event['name'],
                    'date' => $event['date'],
                    'description' => $event['description']
                ];
            }
        }
    }
}

// Odhlášení z akce
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'odhlasit') {
    $event_id = $_POST['event_id'];
    $jmeno = $_SESSION['jmeno'];

    $registrations = json_decode(file_get_contents('prihlaseni.json'), true) ?: [];
    $new_registrations = array_filter($registrations, function($reg) use ($event_id, $jmeno) {
        return !($reg['event_id'] === $event_id && $reg['volunteer'] === $jmeno);
    });

    file_put_contents('prihlaseni.json', json_encode(array_values($new_registrations), JSON_UNESCAPED_UNICODE));
    $_SESSION['message'] = "✅ Úspěšně jste se odhlásili z akce.";
    header('Location: dobrovolnici.php');
    exit;
}

// Příspěvek na nástěnce
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['prispevek'])) {
    $prispevek = trim($_POST['prispevek']);
    $jmeno = $_SESSION['jmeno'];
    $datum = date('d.m.Y H:i:s');
    if (!empty($prispevek)) {
        $new_post = "[$datum] $jmeno: $prispevek\n";
        file_put_contents('nastenka.txt', $new_post, FILE_APPEND | LOCK_EX);
    }
}

$posts = file('nastenka.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Můj profil - Nadační fond 414</title>
    <style>
        body {
            font-family: Georgia, "Times New Roman", serif;
            background: #ffffff;
            color: #4A5B6B;
            margin: 0;
            padding: 0;
        }
        #header {
            background: #ffffff;
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        #logo {
            display: flex;
            align-items: center;
        }
        #logo img {
            height: 40px;
            margin-right: 15px;
        }
        #logo strong {
            font-size: 1.3em;
            color: #2c3e50;
        }
        .logout-btn {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9em;
        }
        .container {
            max-width: 1000px;
            margin: 30px auto;
            padding: 30px;
        }
        h1 {
            text-align: center;
            color: #2c3e50;
            font-size: 1.8em;
            margin-bottom: 30px;
        }
        .section {
            margin: 40px 0;
            padding: 25px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #3498db;
        }
        .section h2 {
            margin-top: 0;
            color: #2c3e50;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        .event {
            background: white;
            padding: 20px;
            margin: 15px 0;
            border-radius: 6px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border-left: 4px solid #2ecc71;
        }
        .event-title {
            font-size: 1.2em;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        .event-detail {
            color: #7f8c8d;
            margin: 3px 0;
        }
        .event-actions {
            margin-top: 15px;
        }
        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9em;
        }
        .btn-unregister {
            background: #f39c12;
            color: white;
        }
        .btn-unregister:hover {
            background: #e67e22;
        }
        .post {
            background: white;
            padding: 15px;
            margin: 15px 0;
            border-radius: 6px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border-left: 4px solid #9b59b6;
        }
        .post-header {
            font-weight: bold;
            color: #34495e;
            margin-bottom: 8px;
            font-size: 0.95em;
        }
        textarea {
            width: 100%;
            padding: 12px;
            margin: 15px 0;
            border: 1px solid #ccc;
            border-radius: 6px;
            height: 100px;
            font-family: inherit;
            resize: vertical;
        }
        button.submit-btn {
            padding: 12px 25px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1em;
        }
        button.submit-btn:hover {
            background: #2980b9;
        }
        footer {
            text-align: center;
            padding: 20px;
            color: #7f8c8d;
            font-size: 0.9em;
            border-top: 1px solid #eee;
            margin-top: 50px;
            background: #fafafa;
        }
        a {
            color: #3498db;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
        .level-badge {
            display: inline-block;
            background: #9b59b6;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8em;
            margin-left: 10px;
        }
        .message {
            text-align: center;
            background: #d4edda;
            color: #155724;
            padding: 15px;
            margin: 20px auto;
            max-width: 800px;
            border-radius: 6px;
            font-weight: bold;
        }
        .stat-box {
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 20px;
            margin: 20px 0;
        }
        .stat-item {
            text-align: center;
            background: #e8f4fd;
            padding: 20px;
            border-radius: 10px;
            flex: 1;
            min-width: 150px;
        }
        .stat-number {
            font-size: 2em;
            font-weight: bold;
            color: #3498db;
        }
        .badge {
            background: #d4edda;
            padding: 10px;
            border-radius: 8px;
            margin: 5px;
            display: inline-block;
            min-width: 120px;
            text-align: center;
        }
        .badge-icon {
            font-size: 1.5em;
            display: block;
        }
    </style>
</head>
<body>
    <div id="header">
        <div id="logo">
            <img src="logo.png" alt="Logo">
            <strong>Nadační fond 414</strong>
        </div>
        <button onclick="window.location.href='odhlaseni.php'" class="logout-btn">Odhlásit se</button>
    </div>

    <div class="container">
        <?php if (isset($_SESSION['message'])): ?>
            <div class="message">
                <?php echo htmlspecialchars($_SESSION['message']); ?>
                <?php unset($_SESSION['message']); ?>
            </div>
        <?php endif; ?>

        <h1>👋 Vítej, <?php echo htmlspecialchars($_SESSION['jmeno']); ?>!</h1>
        <p><strong>Nadační fond 414</strong> – Jsi součástí naší VIP komunity. Děkujeme, že jsi s námi!</p>
        <p>Úroveň: <span class="level-badge">Level <?php echo $_SESSION['level'] ?? '0'; ?></span></p>

        <!-- Hrací sekce -->
        <div class="section">
            <h2>🎮 Můj postup ve hře „Srdce komunity“</h2>
            <?php
            $pocet_akci = count($my_events);
            $hodiny = $pocet_akci * 2;
            $level = $_SESSION['level'] ?? 0;
            $cil = ($level + 1) * 10;
            ?>
            <div class="stat-box">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $hodiny; ?></div>
                    <div>Odpracovaných hodin</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $pocet_akci; ?></div>
                    <div>Splněných akcí</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">Level <?php echo $level; ?></div>
                    <div>Aktuální úroveň</div>
                </div>
            </div>
            <div style="background: #fff3cd; padding: 15px; border-radius: 8px; margin: 20px 0; text-align: center;">
                <strong>🎯 Cíl:</strong> Dosáhnout <?php echo $cil; ?> hodin → odemkneš Level <?php echo $level + 1; ?>!
            </div>
            <div>
                <h3>🏆 Moje odznaky:</h3>
                <div>
                    <?php if ($pocet_akci >= 1): ?>
                        <div class="badge">
                            <span class="badge-icon">🌟</span>
                            <span>První krok</span>
                        </div>
                    <?php endif; ?>
                    <?php if ($hodiny >= 10): ?>
                        <div class="badge">
                            <span class="badge-icon">🏅</span>
                            <span>Pomocník</span>
                        </div>
                    <?php endif; ?>
                    <?php if ($level >= 3): ?>
                        <div class="badge">
                            <span class="badge-icon">👑</span>
                            <span>VIP člen</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Moje akce -->
        <div class="section">
            <h2>📅 Moje nadcházející akce</h2>
            <?php if (count($my_events) > 0): ?>
                <?php foreach ($my_events as $event): ?>
                    <div class="event">
                        <div class="event-title"><?php echo htmlspecialchars($event['name']); ?></div>
                        <div class="event-detail">📆 Datum: <?php echo htmlspecialchars($event['date']); ?></div>
                        <div class="event-detail">📝 Popis: <?php echo nl2br(htmlspecialchars($event['description'])); ?></div>
                        <div class="event-actions">
                            <form method="post" style="display: inline;" onsubmit="return confirm('Opravdu se chcete odhlásit z akce „<?php echo htmlspecialchars($event['name']); ?>“?');">
                                <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                <button type="submit" name="action" value="odhlasit" class="btn btn-unregister">❌ Odhlásit se z akce</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>Ještě jsi se nepřihlásil/a na žádnou akci. <a href="kalendar.php">Podívej se na kalendář</a> a vyber si, kde chceš pomáhat.</p>
            <?php endif; ?>
        </div>

        <!-- Důležité dokumenty -->
        <div class="section">
            <h2>📄 Důležité dokumenty</h2>
            <ul>
                <li><a href="#">Návod: Jak se dostat do domu</a></li>
                <li><a href="#">Kontakty na záchranné linky</a></li>
                <li><a href="#">Pravidla komunity</a></li>
                <li><a href="#">Etický kodex</a></li>
            </ul>
        </div>

        <!-- Nástěnka -->
        <div class="section">
            <h2>💬 Nástěnka komunity</h2>
            <p>Sdílejte zkušenosti, ptejte se nebo pomáhejte ostatním. Každý příspěvek má časové razítko.</p>
            <form method="post">
                <textarea name="prispevek" placeholder="Napište svůj příspěvek..." required></textarea>
                <button type="submit" class="submit-btn">Přidat příspěvek</button>
            </form>
            <h3>Nejnovější příspěvky:</h3>
            <?php if (count($posts) > 0): ?>
                <?php foreach (array_reverse($posts) as $post): ?>
                    <div class="post">
                        <div class="post-header"><?php echo htmlspecialchars($post); ?></div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>Zatím zde nejsou žádné příspěvky. Buďte první!</p>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <p><a href="index.php#kontakt">Kontakt</a> | <a href="gdpr.htm">GDPR</a> | <a href="kodex.htm">Etický kodex</a></p>
        <p>© 2025 Nadační fond 414 | Všechna práva vyhrazena</p>
    </footer>
</body>
</html>