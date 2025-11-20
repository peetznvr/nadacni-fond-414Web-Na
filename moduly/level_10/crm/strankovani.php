<?php
/**
 * 📄 Modul: Stránkování
 * 
 * 🔧 Funkce:
 * - Zobrazuje odkazy na stránky
 * - Omezení na 7 stránek (3 před, 3 za)
 */
?>
<?php if ($celkem_stranek > 1): ?>
    <div class="pagination" style="margin-top:16px;">
        <?php for ($i = max(1, $stranka - 3); $i <= min($celkem_stranek, $stranka + 3); $i++): ?>
            <a href="?page=<?= $i ?>&q=<?= urlencode($hledat) ?>&typ=<?= htmlspecialchars($typ_filtr) ?>&sort=<?= urlencode($razeni) ?>&dir=<?= $razeni_smer ?>" 
               class="btn <?= $i === $stranka ? 'btn-purple' : 'btn-blue' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
<?php endif; ?>