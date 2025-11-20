<?php
session_start();

if (!isset($_SESSION['dobrovolnik']) || $_SESSION['dobrovolnik'] !== true) {
    header('Location: prihlaseni.php');
    exit;
}

// Načteme data
$events = json_decode(file_get_contents('akce.json'), true) ?: [];
$registrations = json_decode(file_get_contents('prihlaseni.json'), true) ?: [];
$users = json_decode(file_get_contents('dobrovolnici.json'), true) ?: [];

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
    $_SESSION['message'] = "Úspěšně jste se odhlásili z akce.";
    header('Location: dobrovolnici.php');
    exit;
}

// Příspěvek na nástěnce
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['prispevek'])) {
    $prispevek = trim($_POST['prispevek']);
    $jmeno = $_SESSION['jmeno'];
    $datum = date('d.m.Y H:i:s');
    if (!empty($prispevek)) {
        $new_post = "[$datum] $jmeno: $prispevek ❤️\n";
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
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
        }
        #logo {
            display: flex;
            align-items: center;
        }
        #logo a {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: #2c3e50;
        }
        #logo img {
            height: 36px;
            margin-right: 10px;
        }
        #logo strong {
            font-size: 1.3em;
            font-weight: 600;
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
            font-weight: 600;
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
            font-weight: 600;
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
            font-weight: 600;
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
            display: flex;
            background: #ffffff;
            padding: 15px;
            margin: 15px 0;
            border-radius: 6px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border-left: 5px solid #9b59b6;
        }
        .post-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            margin-right: 15px;
            object-fit: cover;
        }
        .post-content {
            flex: 1;
        }
        .post-header {
            font-weight: 600;
            color: #34495e;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
        }
        .post-author {
            margin-right: 10px;
        }
        .post-date {
            font-size: 0.85em;
            color: #7f8c8d;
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
            font-weight: 600;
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
        /* Barvy pro levely (nepovinné, pro vizuální rozlišení) */
        .level-5 { border-left-color: #f39c12; } /* Rada */
        .level-2 { border-left-color: #27ae60; } /* Donátoři */
        .level-3 { border-left-color: #3498db; } /* Dobrovolníci */
        .level-4 { border-left-color: #9b59b6; } /* Ostatní */
    </style>
</head>
<body>
    <div id="header">
        <div id="logo">
            <a href="index.php">
                <img src="logo.png" alt="Logo">
                <strong>Nadační fond 414</strong>
            </a>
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
        <p><strong>Nadační fond 414</strong> – Jsi součástí naší komunity. Děkujeme, že jsi s námi!</p>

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
                            <form method="post" style="display: inline;" onsubmit="return confirm('Opravdu se chcete odhlásit z této akce?');">
                                <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                <button type="submit" name="action" value="odhlasit" class="btn btn-unregister">Odhlásit se z akce</button>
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

        <!-- Nástěnka srdcí -->
        <div class="section">
            <h2>💬 Nástěnka srdcí</h2>
            <p>Sdílejte zkušenosti, ptejte se nebo pomáhejte ostatním. Každý příspěvek končí srdíčkem ❤️.</p>

            <!-- Interní text pro nejvyšší level -->
            <?php if (($_SESSION['level'] ?? 0) === 5): ?>
                <div style="background: #e8f4fd; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #3498db;">
                    <strong>Poselství pro Strážce odkazu:</strong><br>
                    Vy nehlídáte budovy. Vy nehlídáte peníze. Vy hlídáte paměť na to, co je lidské.<br>
                    Paměť na klid. Paměť na něhu. Paměť na to, že láska je jediná skutečná síla.<br>
                    A když někdo zapomene – vy mu připomenete: „Nemusíš nic dělat. Jen být tady. Jen milovat. Jen vidět.“
                </div>
            <?php endif; ?>

            <form method="post">
                <textarea name="prispevek" placeholder="Napište svůj příspěvek... (např. 'Dnes jsem pomohl v kuchyni – bylo to skvělé!')" required></textarea>
                <button type="submit" class="submit-btn">Přidat příspěvek</button>
            </form>
            <h3>Nejnovější příspěvky:</h3>
            <?php if (count($posts) > 0): ?>
                <?php
                // Rozdělíme příspěvky podle levelu autora
                $posts_by_level = [
                    5 => [], // Nejvyšší level (Rada)
                    2 => [], // Donátoři
                    3 => [], // Dobrovolníci
                    4 => []  // Ostatní
                ];

                foreach ($posts as $post) {
                    $parts = explode('] ', $post, 2);
                    if (count($parts) == 2) {
                        $header = $parts[0] . ']';
                        $content = $parts[1];
                        // Zjistíme jméno autora
                        preg_match('/\] (.+?):/', $header, $matches);
                        $author_name = $matches[1] ?? '';
                        // Najdeme level autora
                        $author_level = 4; // default = ostatní
                        $author_avatar = 'avatar.png'; // default avatar
                        foreach ($users as $user) {
                            if ($user['jmeno'] === $author_name) {
                                $author_level = $user['level'] ?? 4;
                                break;
                            }
                        }
                        // Přidáme do správného levelu, pokud je v seznamu (5,2,3,4)
                        if (in_array($author_level, [5,2,3,4])) {
                            $posts_by_level[$author_level][] = [
                                'post' => $post,
                                'header' => $header,
                                'content' => $content,
                                'author_name' => $author_name,
                                'author_avatar' => $author_avatar,
                                'level' => $author_level
                            ];
                        } else {
                            // Pokud level není 5,2,3,4, zařadíme mezi ostatní (4)
                            $posts_by_level[4][] = [
                                'post' => $post,
                                'header' => $header,
                                'content' => $content,
                                'author_name' => $author_name,
                                'author_avatar' => $author_avatar,
                                'level' => 4
                            ];
                        }
                    } else {
                        // Pokud se nepodaří parsovat, zařadíme mezi ostatní
                        $posts_by_level[4][] = [
                            'post' => $post,
                            'header' => '',
                            'content' => $post,
                            'author_name' => 'Anonym',
                            'author_avatar' => 'avatar.png',
                            'level' => 4
                        ];
                    }
                }

                // Zobrazíme příspěvky v pořadí: 5 → 2 → 3 → 4
                $level_order = [5, 2, 3, 4];
                foreach ($level_order as $level) {
                    foreach ($posts_by_level[$level] as $item) {
                        echo '<div class="post level-' . $item['level'] . '">';
                        echo '<img src="' . htmlspecialchars($item['author_avatar']) . '" alt="Avatar" class="post-avatar">';
                        echo '<div class="post-content">';
                        echo '<div class="post-header">';
                        echo '<span class="post-author">' . htmlspecialchars($item['author_name']) . '</span>';
                        echo '<span class="post-date">' . str_replace(']', '', str_replace('[', '', $item['header'])) . '</span>';
                        echo '</div>';
                        echo '<div>' . nl2br(htmlspecialchars($item['content'])) . '</div>';
                        echo '</div>';
                        echo '</div>';
                    }
                }
                ?>
            <?php else: ?>
                <p>Zatím zde nejsou žádné příspěvky. Buďte první!</p>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <p><a href="index.php#kontakt">Kontakt</a> | <a href="gdpr.htm">GDPR</a> | <a href="cookies.htm">Cookies</a></p>
        <p>© 2025 Nadační fond 414 | Všechna práva vyhrazena</p>
    </footer>
</body>
</html>