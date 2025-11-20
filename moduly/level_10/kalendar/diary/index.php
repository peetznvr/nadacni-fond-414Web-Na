<?php
date_default_timezone_set('Europe/Prague');

// Získání aktuálního měsíce a roku
$mesic = isset($_GET['m']) ? (int)$_GET['m'] : (int)date('n');
$rok = isset($_GET['y']) ? (int)$_GET['y'] : (int)date('Y');
$mesic = max(1, min(12, $mesic));
$rok = max(1900, min(2100, $rok));

// Typ pohledu
$view = $_GET['view'] ?? 'month';

// Načtení dat pro týden/den
if ($view === 'week') {
    $datum = $_GET['date'] ?? date('Y-m-d');
    $timestamp = strtotime($datum);
    // Pondělí této neděle (pro týden)
    if (date('N', $timestamp) == 7) { // pokud je neděle, "this week" je příští týden
        $pondeli = strtotime('monday last week', $timestamp);
    } else {
        $pondeli = strtotime('monday this week', $timestamp);
    }
} elseif ($view === 'day') {
    $datum = $_GET['date'] ?? date('Y-m-d');
}

function mesicNazev($cislo) {
    $nazvy = [1=>'Leden','Únor','Březen','Duben','Květen','Červen',
        'Červenec','Srpen','Září','Říjen','Listopad','Prosinec'];
    return $nazvy[$cislo] ?? '';
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📅 Můj Diář</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>📅 Můj Diář</h1>
            <div class="view-toggle">
                <a href="?view=month&m=<?= $mesic ?>&y=<?= $rok ?>" class="view-btn <?= $view === 'month' ? 'active' : '' ?>">Měsíc</a>
                <a href="?view=week&date=<?= date('Y-m-d') ?>" class="view-btn <?= $view === 'week' ? 'active' : '' ?>">Týden</a>
                <a href="?view=day&date=<?= date('Y-m-d') ?>" class="view-btn <?= $view === 'day' ? 'active' : '' ?>">Den</a>
            </div>
            <div class="calendar-nav">
                <?php if ($view === 'month'): ?>
                    <a href="?view=month&m=<?= $mesic == 1 ? 12 : $mesic - 1 ?>&y=<?= $mesic == 1 ? $rok - 1 : $rok ?>" class="nav-btn">&laquo; Předchozí</a>
                    <h2><?= mesicNazev($mesic) ?> <?= $rok ?></h2>
                    <a href="?view=month&m=<?= $mesic == 12 ? 1 : $mesic + 1 ?>&y=<?= $mesic == 12 ? $rok + 1 : $rok ?>" class="nav-btn">Další &raquo;</a>
                <?php elseif ($view === 'week'): ?>
                    <a href="?view=week&date=<?= date('Y-m-d', strtotime('-7 days', $pondeli)) ?>" class="nav-btn">&laquo; Předchozí</a>
                    <h2><?= date('j.n.', $pondeli) ?> – <?= date('j.n.Y', strtotime('+6 days', $pondeli)) ?></h2>
                    <a href="?view=week&date=<?= date('Y-m-d', strtotime('+7 days', $pondeli)) ?>" class="nav-btn">Další &raquo;</a>
                <?php elseif ($view === 'day'): ?>
                    <a href="?view=day&date=<?= date('Y-m-d', strtotime('-1 day', strtotime($datum))) ?>" class="nav-btn">&laquo; Předchozí</a>
                    <h2><?= date('j.n.Y', strtotime($datum)) ?></h2>
                    <a href="?view=day&date=<?= date('Y-m-d', strtotime('+1 day', strtotime($datum))) ?>" class="nav-btn">Další &raquo;</a>
                <?php endif; ?>
            </div>
        </header>

        <!-- MĚSÍČNÍ POHLED -->
        <?php if ($view === 'month'): ?>
            <div class="calendar">
                <div class="calendar-header">
                    <?php foreach (['Ne', 'Po', 'Út', 'St', 'Čt', 'Pá', 'So'] as $den): ?>
                        <div class="day-header"><?= $den ?></div>
                    <?php endforeach; ?>
                </div>
                <div class="calendar-grid">
                    <?php
                    $prvniDen = date('w', mktime(0, 0, 0, $mesic, 1, $rok)); // 0 = neděle
                    for ($i = 0; $i < $prvniDen; $i++): ?>
                        <div class="day empty"></div>
                    <?php endfor; ?>

                    <?php for ($den = 1; $den <= cal_days_in_month(CAL_GREGORIAN, $mesic, $rok); $den++): ?>
                        <?php
                        $datum = sprintf('%04d-%02d-%02d', $rok, $mesic, $den);
                        $dnesni = ($rok == date('Y') && $mesic == date('n') && $den == date('j'));
                        ?>
                        <div class="day <?= $dnesni ? 'today' : '' ?>" data-date="<?= $datum ?>">
                            <div class="day-number"><?= $den ?></div>
                            <div class="day-notes" id="notes-<?= $datum ?>">
                                <?php
                                if (file_exists('diar.txt')) {
                                    $lines = file('diar.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                                    foreach ($lines as $line) {
                                        if (strpos($line, '|') !== false) {
                                            [$d, $t] = explode('|', $line, 2);
                                            if ($d === $datum) {
                                                echo htmlspecialchars($t) . '<br>';
                                            }
                                        }
                                    }
                                }
                                ?>
                            </div>
                            <button class="add-note-btn" title="Přidat poznámku">+</button>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

        <!-- TÝDENNÍ POHLED -->
        <?php elseif ($view === 'week'): ?>
            <div class="week-view">
                <?php
                $dny = [];
                for ($i = 0; $i < 7; $i++) {
                    $den = strtotime("+$i days", $pondeli);
                    $dny[] = date('Y-m-d', $den);
                }
                ?>
                <?php foreach ($dny as $d): ?>
                    <?php
                    $denInfo = date('j.n.', strtotime($d));
                    $nazevDne = ['Po', 'Út', 'St', 'Čt', 'Pá', 'So', 'Ne'][date('N', strtotime($d)) - 1];
                    $dnesni = ($d === date('Y-m-d'));
                    ?>
                    <div class="week-day <?= $dnesni ? 'today' : '' ?>" data-date="<?= $d ?>">
                        <div class="week-day-header">
                            <div class="day-name"><?= $nazevDne ?></div>
                            <div class="day-number"><?= $denInfo ?></div>
                        </div>
                        <div class="day-notes" id="notes-<?= $d ?>">
                            <?php
                            if (file_exists('diar.txt')) {
                                $lines = file('diar.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                                foreach ($lines as $line) {
                                    if (strpos($line, '|') !== false) {
                                        [$d2, $t] = explode('|', $line, 2);
                                        if ($d2 === $d) {
                                            echo htmlspecialchars($t) . '<br>';
                                        }
                                    }
                                }
                            }
                            ?>
                        </div>
                        <button class="add-note-btn" title="Přidat poznámku">+</button>
                    </div>
                <?php endforeach; ?>
            </div>

        <!-- DENNÍ POHLED -->
        <?php elseif ($view === 'day'): ?>
            <div class="day-view <?= $datum === date('Y-m-d') ? 'today' : '' ?>" data-date="<?= $datum ?>">
                <h2><?= date('j.n.Y', strtotime($datum)) ?> 
                    <span class="day-abbr"><?= ['Ne','Po','Út','St','Čt','Pá','So'][date('w', strtotime($datum))] ?></span>
                </h2>
                <div class="day-notes" id="notes-<?= $datum ?>">
                    <?php
                    if (file_exists('diar.txt')) {
                        $lines = file('diar.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                        foreach ($lines as $line) {
                            if (strpos($line, '|') !== false) {
                                [$d, $t] = explode('|', $line, 2);
                                if ($d === $datum) {
                                    echo htmlspecialchars($t) . '<br>';
                                }
                            }
                        }
                    }
                    ?>
                </div>
                <button class="add-note-btn large" title="Přidat poznámku">+ Přidat poznámku</button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal pro přidání poznámky -->
    <div id="noteModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>Přidat poznámku – <span id="modalDate"></span></h3>
            <textarea id="noteText" placeholder="Napiš svůj plán, úkol nebo myšlenku..."></textarea>
            <button id="saveNoteBtn">Uložit</button>
        </div>
    </div>

    <script>
        window.diaryState = {
            view: '<?= $view ?>',
            date: '<?= $view === 'month' ? date('Y-m-d') : ($view === 'week' ? date('Y-m-d', $pondeli) : $datum) ?>'
        };

        document.querySelectorAll('.add-note-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const container = this.closest('[data-date]');
                const date = container.dataset.date;
                document.getElementById('modalDate').textContent = formatDateForDisplay(date);
                document.getElementById('noteText').value = '';
                document.getElementById('noteModal').style.display = 'block';
            });
        });

        document.getElementById('saveNoteBtn').addEventListener('click', () => {
            const text = document.getElementById('noteText').value.trim();
            const date = document.getElementById('modalDate').textContent.split(' ')[0]; // extrahuje datum z formátu "5.11.2025"

            if (!text) return;

            fetch('api/save.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `date=${encodeURIComponent(date)}&text=${encodeURIComponent(text)}`
            })
            .then(() => location.reload());
        });

        document.querySelector('.close').onclick = () => {
            document.getElementById('noteModal').style.display = 'none';
        };
        window.onclick = (e) => {
            if (e.target === document.getElementById('noteModal')) {
                document.getElementById('noteModal').style.display = 'none';
            }
        };

        function formatDateForDisplay(dateStr) {
            const [y, m, d] = dateStr.split('-');
            const monthNames = ['Leden', 'Únor', 'Březen', 'Duben', 'Květen', 'Červen',
                'Červenec', 'Srpen', 'Září', 'Říjen', 'Listopad', 'Prosinec'];
            return `${parseInt(d)}. ${monthNames[parseInt(m)-1]} ${y}`;
        }
    </script>
    <script src="js/script.js"></script>
</body>
</html>