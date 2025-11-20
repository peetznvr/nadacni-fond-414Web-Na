<?php
// ====================================================================================================
// FILE: /kalendar.php
// ROLE: Veřejný výpis kalendáře událostí — čte soubory z /docs/txt/kalendar/*.txt
// DEPENDENCIES:
//   - Složka: /docs/txt/kalendar/ — musí existovat (nebo se zobrazí prázdný kalendář)
//   - Google Analytics: G-0Y540HBY5B
// ====================================================================================================

$calendar_dir = $_SERVER['DOCUMENT_ROOT'] . '/docs/txt/kalendar/';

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

// Seřadíme od nejbližších (nejdřívějších) událostí
usort($events, function($a, $b) {
    $dateA = $a['date'] . ' ' . ($a['time'] ?: '00:00');
    $dateB = $b['date'] . ' ' . ($b['time'] ?: '00:00');
    return strtotime($dateA) <=> strtotime($dateB);
});
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kalendář událostí — Nadační fond 414</title>
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-0Y540HBY5B"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'G-0Y540HBY5B');
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            padding: 0;
            background: #121212;
            color: #e0e0e0;
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
        }
        .container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 30px;
        }
        h1 {
            color: #ffffff;
            margin: 0 0 40px;
            font-weight: 700;
            font-size: 36px;
            text-align: center;
            position: relative;
        }
        h1::after {
            content: '';
            display: block;
            width: 80px;
            height: 4px;
            background: #3498db;
            margin: 15px auto 0;
            border-radius: 2px;
        }
        .event-card {
            background: #1e1e1e;
            border-left: 4px solid #3498db;
            padding: 25px;
            margin: 30px 0;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .event-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.4);
        }
        .event-title {
            font-size: 24px;
            font-weight: 600;
            color: #ffffff;
            margin: 0 0 15px;
            line-height: 1.3;
        }
        .event-meta {
            display: flex;
            gap: 24px;
            font-size: 15px;
            color: #b0b0b0;
            margin: 0 0 20px;
            flex-wrap: wrap;
            align-items: center;
        }
        .event-meta span {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .event-description {
            font-size: 16px;
            line-height: 1.7;
            color: #cccccc;
        }
        .no-events {
            text-align: center;
            color: #95a5a6;
            font-style: italic;
            padding: 80px 20px;
            font-size: 20px;
            background: #1e1e1e;
            border-radius: 12px;
            margin: 30px 0;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }
        @media (max-width: 768px) {
            .container { padding: 20px 15px; margin: 20px auto; }
            h1 { font-size: 28px; }
            .event-title { font-size: 20px; }
            .event-meta { flex-direction: column; gap: 10px; }
            .event-card { padding: 20px; margin: 20px 0; }
        }
    </style>
</head>
<body>

    <div class="container">
        <h1>📅 Kalendář událostí</h1>

        <?php if (empty($events)): ?>
            <div class="no-events">
                🕊️ Zatím nejsou naplánovány žádné události.
            </div>
        <?php else: ?>
            <?php foreach ($events as $event): ?>
                <div class="event-card">
                    <h2 class="event-title"><?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                    <div class="event-meta">
                        <span>📅 <?= htmlspecialchars($event['date'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php if (!empty($event['time'])): ?>
                            <span>⏰ <?= htmlspecialchars($event['time'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                        <?php if (!empty($event['location'])): ?>
                            <span>📍 <?= htmlspecialchars($event['location'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($event['description'])): ?>
                        <div class="event-description">
                            <?= nl2br(htmlspecialchars($event['description'], ENT_QUOTES, 'UTF-8')) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</body>
</html>