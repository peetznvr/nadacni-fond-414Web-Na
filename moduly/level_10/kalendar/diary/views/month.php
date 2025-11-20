<?php
$mesic = isset($_GET['m']) ? (int)$_GET['m'] : (int)date('n');
$rok = isset($_GET['y']) ? (int)$_GET['y'] : (int)date('Y');
$mesic = max(1, min(12, $mesic));
$rok = max(1900, min(2100, $rok));
$pocetDnu = cal_days_in_month(CAL_GREGORIAN, $mesic, $rok);
$prvniDen = date('w', mktime(0, 0, 0, $mesic, 1, $rok)); // 0 = neděle
$dnyVTydnu = ['Ne', 'Po', 'Út', 'St', 'Čt', 'Pá', 'So'];

function mesicNazev($cislo) {
    $nazvy = [1=>'Leden','Únor','Březen','Duben','Květen','Červen',
        'Červenec','Srpen','Září','Říjen','Listopad','Prosinec'];
    return $nazvy[$cislo] ?? '';
}
?>

<div class="calendar">
    <div class="calendar-header">
        <?php foreach ($dnyVTydnu as $den): ?>
            <div class="day-header"><?= $den ?></div>
        <?php endforeach; ?>
    </div>
    <div class="calendar-grid">
        <?php for ($i = 0; $i < $prvniDen; $i++): ?>
            <div class="day empty"></div>
        <?php endfor; ?>
        <?php for ($den = 1; $den <= $pocetDnu; $den++): ?>
            <?php
            $datum = sprintf('%04d-%02d-%02d', $rok, $mesic, $den);
            $dnesni = ($rok == date('Y') && $mesic == date('n') && $den == date('j'));
            ?>
            <div class="day <?= $dnesni ? 'today' : '' ?>" data-date="<?= $datum ?>">
                <div class="day-number"><?= $den ?></div>
                <div class="day-notes" id="notes-<?= $datum ?>"></div>
                <button class="add-note-btn" title="Přidat poznámku">+</button>
            </div>
        <?php endfor; ?>
    </div>
</div>

<script>
    window.diaryPeriod = '<?= mesicNazev($mesic) ?> <?= $rok ?>';
</script>