<?php
$datum = $_GET['date'] ?? date('Y-m-d');
$denInfo = date('j. n. Y', strtotime($datum));
$denTyden = ['Neděle', 'Pondělí', 'Úterý', 'Středa', 'Čtvrtek', 'Pátek', 'Sobota'][date('w', strtotime($datum))];
$dnesni = ($datum === date('Y-m-d'));
?>

<div class="day-view <?= $dnesni ? 'today' : '' ?>" data-date="<?= $datum ?>">
    <h2><?= $denTyden ?>, <?= $denInfo ?></h2>
    <div class="day-notes" id="notes-<?= $datum ?>"></div>
    <button class="add-note-btn large" title="Přidat poznámku">+ Přidat poznámku</button>
</div>

<script>
    window.diaryPeriod = '<?= $denTyden ?>, <?= $denInfo ?>';
</script>