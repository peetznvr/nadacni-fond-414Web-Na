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
            padding: 30px 20px;
            font-family: 'Inter', sans-serif;
            background: #f8f9fa;
            color: #333;
            line-height: 1.6;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        h1 {
            color: #2c3e50;
            margin: 0 0 30px;
            font-weight: 700;
            font-size: 32px;
            text-align: center;
            border-bottom: 3px solid #3498db;
            padding-bottom: 15px;
        }
        .event-card {
            background: #f8f9fa;
            border-left: 4px solid #3498db;
            padding: 20px;
            margin: 25px 0;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .event-title {
            font-size: 22px;
            font-weight: 600;
            color: #2c3e50;
            margin: 0 0 10px;
        }
        .event-meta {
            display: flex;
            gap: 20px;
            font-size: 15px;
            color: #555;
            margin: 0 0 15px;
            flex-wrap: wrap;
        }
        .event-meta span {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .event-description {
            font-size: 16px;
            line-height: 1.7;
            color: #444;
        }
        .no-events {
            text-align: center;
            color: #7f8c8d;
            font-style: italic;
            padding: 60px 20px;
            font-size: 18px;
        }
        @media (max-width: 768px) {
            body { padding: 15px 10px; }
            .container { padding: 20px 15px; }
            h1 { font-size: 26px; }
            .event-title { font-size: 20px; }
            .event-meta { flex-direction: column; gap: 8px; }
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