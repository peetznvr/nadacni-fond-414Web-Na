<?php
$datum = $_GET['date'] ?? date('Y-m-d');
$timestamp = strtotime($datum);
// Najdi pondělí týdne (pokud chceš Po–Ne; uprav dle potřeby)
$pondeli = strtotime('monday this week', $timestamp);
if (date('N', $timestamp) == 7) { // pokud je neděle, "this week" je příští týden
    $pondeli = strtotime('monday last week', $timestamp);
}

$dny = [];
for ($i = 0; $i < 7; $i++) {
    $den = strtotime("+$i days", $pondeli);
    $dny[] = date('Y-m-d', $den);
}
?>

<div class="week-view">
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
            <div class="day-notes" id="notes-<?= $d ?>"></div>
            <button class="add-note-btn" title="Přidat poznámku">+</button>
        </div>
    <?php endforeach; ?>
</div>

<script>
    const pondeli = '<?= date('j.n.Y', $pondeli) ?>';
    const nedele = '<?= date('j.n.Y', strtotime('+6 days', $pondeli)) ?>';
    window.diaryPeriod = `${pondeli} – ${nedele}`;
</script>