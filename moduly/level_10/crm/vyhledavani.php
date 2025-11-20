<?php
/**
 * 🔍 Modul: Vyhledávání a filtry
 * 
 * 🔧 Funkce:
 * - Hledání podle jména, emailu, firmy
 * - Filtr podle typu kontaktu
 */
?>
<form method="GET" style="margin:10px 0;">
    <input type="text" name="q" placeholder="Hledat..." value="<?= htmlspecialchars($hledat) ?>" style="width:200px;">
    <select name="typ">
        <option value="">Všechny typy</option>
        <option value="osoba" <?= $typ_filtr === 'osoba' ? 'selected' : '' ?>>Osoba</option>
        <option value="firma" <?= $typ_filtr === 'firma' ? 'selected' : '' ?>>Firma</option>
        <option value="interni_uzivatel" <?= $typ_filtr === 'interni_uzivatel' ? 'selected' : '' ?>>Interní</option>
    </select>
    <button type="submit" class="btn btn-purple">Filtrovat</button>
    <?php if ($hledat || $typ_filtr): ?>
        <a href="index.php" class="btn btn-blue">Zrušit filtry</a>
    <?php endif; ?>
</form>