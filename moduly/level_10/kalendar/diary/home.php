<?php
date_default_timezone_set('Europe/Prague');

// Načtení všech záznamů
$zaznamy = [];
if (file_exists('diar.txt')) {
    $lines = file('diar.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '|') === false) continue;
        [$datum, $text] = explode('|', $line, 2);
        // Pokud je datum v minulosti, nebo dnes, přidáme do seznamu
        if (strtotime($datum) >= strtotime('-1 day')) { // např. záznamy od včera do budoucnosti
            $zaznamy[] = [
                'datum' => $datum,
                'text' => $text,
                'cas' => substr($text, 0, strpos($text, ' ') ?: strlen($text)) // pokud začíná časem
            ];
        }
    }
}

// Seřazení podle data
usort($zaznamy, function($a, $b) {
    return strtotime($a['datum']) <=> strtotime($b['datum']);
});
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📅 Můj Diář – Úkoly</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>📅 Můj Diář – Úkoly</h1>
            <button id="addTaskBtn" class="add-task-btn">+ Přidat úkol</button>
        </header>

        <main class="task-list">
            <?php if (!empty($zaznamy)): ?>
                <?php foreach ($zaznamy as $idx => $z): ?>
                    <div class="task-item" data-index="<?= $idx ?>" data-date="<?= $z['datum'] ?>">
                        <div class="task-date">
                            <?= date('j.n.', strtotime($z['datum'])) ?> 
                            <span class="day-abbr"><?= ['Ne','Po','Út','St','Čt','Pá','So'][date('w', strtotime($z['datum']))] ?></span>
                        </div>
                        <div class="task-title"><?= htmlspecialchars($z['text']) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty">Žádné úkoly. Klikni na „Přidat úkol“.</div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Modal pro detailní zobrazení/editaci -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>Upravit úkol</h3>
            <input type="hidden" id="editIndex">
            <input type="hidden" id="originalDate">
            <label>Datum:</label>
            <input type="date" id="editDate" required><br>
            <label>Čas (volitelně):</label>
            <input type="time" id="editTime"><br>
            <label>Text:</label>
            <textarea id="editText" placeholder="Napiš popis úkolu..."></textarea><br>
            <button id="saveEditBtn">Uložit změny</button>
            <button id="deleteBtn" class="delete">Smazat</button>
        </div>
    </div>

    <script>
        // Globální proměnná pro uložení záznamů
        window.taskList = <?= json_encode($zaznamy) ?>;
    </script>
    <script src="js/script.js"></script>
</body>
</html>