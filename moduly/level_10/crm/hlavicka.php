<?php
/**
 * 📊 Modul: Hlavička a statistiky
 * 
 * 🔧 Funkce:
 * - Zobrazuje počty: celkem, firmy, osoby, důležité, levely, stavy
 * - Data čte z proměnné $statistiky (předáno z index.php)
 */
?>
<div class="stats">
    <div class="stat-box">Celkem: <strong><?= $statistiky['celkem'] ?></strong></div>
    <div class="stat-box">Firmy: <strong><?= $statistiky['firmy'] ?></strong></div>
    <div class="stat-box">Osoby: <strong><?= $statistiky['osoby'] ?></strong></div>
    <div class="stat-box">Interní: <strong><?= $statistiky['interni'] ?></strong></div>
    <div class="stat-box">Důležité: <strong><?= $statistiky['dulezite'] ?></strong></div>
    <div class="stat-box">Aktivní: <strong><?= $statistiky['aktivni'] ?></strong></div>
    <div class="stat-box">Neaktivní: <strong><?= $statistiky['neaktivni'] ?></strong></div>
    <?php for ($i = 1; $i <= 10; $i++): ?>
        <div class="stat-box">Lvl <?= $i ?>: <strong><?= $statistiky["level$i"] ?? 0 ?></strong></div>
    <?php endfor; ?>
</div>