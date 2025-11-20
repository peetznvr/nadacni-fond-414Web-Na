<?php
/**
 * 📋 Modul: Tabulkový výpis kontaktů
 * 
 * 🔧 Funkce:
 * - Zobrazuje všechny kontakty z `uzivatele`
 * - Umožňuje editaci buněk
 * - Barevné pozadí podle levelu
 */
?>
<div style="overflow-x:auto;">
    <table class="excel-view">
        <thead>
            <tr>
                <th><input type="checkbox" id="select-all"></th>
                <?php if (!empty($kontakty)): 
                    $hlavicky = array_keys($kontakty[0]);
                    foreach ($hlavicky as $h):
                        $nova_razeni = $razeni === $h && $razeni_smer === 'asc' ? 'desc' : 'asc';
                ?>
                    <th onclick="location.href='?sort=<?= urlencode($h) ?>&dir=<?= $nova_razeni ?>&q=<?= urlencode($hledat) ?>&typ=<?= urlencode($typ_filtr) ?>&page=<?= $stranka ?>'">
                        <?= htmlspecialchars($h) ?> <?= $razeni === $h ? ($razeni_smer === 'asc' ? '▲' : '▼') : '' ?>
                    </th>
                <?php endforeach; endif; ?>
                <th>Akce</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($kontakty as $k): 
                $level = isset($k['level']) ? (int)$k['level'] : 1;
                $bg = $level_barvy[$level] ?? '#252526';
            ?>
                <tr style="background-color: <?= $bg ?> !important;">
                    <td><input type="checkbox" name="vybrane_id[]" value="<?= (int)$k['id'] ?>" class="row-checkbox"></td>
                    <?php foreach ($hlavicky as $sloupec): ?>
                        <td class="editable" 
                            data-id="<?= (int)$k['id'] ?>" 
                            data-col="<?= htmlspecialchars($sloupec) ?>"
                            contenteditable="true"
                            onblur="ulozZmenu(this)"
                            onkeydown="if(event.key==='Enter'){ulozZmenu(this); event.preventDefault();}">
                            <?php
                            $hodnota = $k[$sloupec] ?? '';
                            if ($sloupec === 'dulezity') {
                                echo $hodnota ? 'Ano' : 'Ne';
                            } else {
                                echo htmlspecialchars($hodnota);
                            }
                            ?>
                        </td>
                    <?php endforeach; ?>
                    <td>
                        <a href="detail.php?id=<?= (int)$k['id'] ?>" class="btn btn-sm btn-purple" style="font-size:10px;">Detail</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>