<?php
/**
 * CRM – Prehled kontaktu pro Nadačni fond 414
 * 
 * Funkce:
 * - Prace s jedinou tabulkou 'uzivatele'
 * - Statistiky podle typu, levelu, stavu
 * - Editace bunek primo v tabulce
 * - Hromadne akce: email, smazani
 * - Barvy podle levelu
 * - Sloupce pro fundraising: adresa, darovani, vztah k NF
 * - Import nového řádku přímo do tabulky
 */

require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

// Rezim a razeni
$rezim = 'tabulka';
$razeni = $_GET['sort'] ?? 'id';
$razeni_smer = ($_GET['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

// Hromadne akce
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vybrane_id = $_POST['vybrane_id'] ?? [];
    if (!empty($vybrane_id)) {
        // Ochrana proti SQL injection – jen INT hodnoty
        $vybrane_id = array_map('intval', $vybrane_id);
        $placeholders = str_repeat('?,', count($vybrane_id) - 1) . '?';
        if (isset($_POST['hromadne_smazat'])) {
            $pdo->prepare("DELETE FROM uzivatele WHERE id IN ($placeholders)")->execute($vybrane_id);
        } elseif (isset($_POST['hromadne_email'])) {
            header('Location: hromadny_email.php?ids=' . implode(',', $vybrane_id));
            exit;
        }
    }
    // Přesměrování bez POST dat (prevence opakovaného odeslání)
    $redirect = $_SERVER['REQUEST_URI'];
    if (strpos($redirect, '?') === false) {
        $redirect .= '?';
    } else {
        $redirect .= '&';
    }
    // Odstraníme POST parametry z URL
    $redirect = strtok($redirect, '?');
    $get_params = $_GET;
    unset($get_params['sort'], $get_params['dir']); // ty už jsou v REQUEST_URI
    if (!empty($get_params)) {
        $redirect .= '?' . http_build_query($get_params);
    }
    header('Location: ' . $redirect);
    exit;
}

// Filtry a strankovani
$hledat = trim($_GET['q'] ?? '');
$typ_filtr = $_GET['typ'] ?? '';
$stranka = max(1, (int)($_GET['page'] ?? 1));
$limit = 50;
$offset = ($stranka - 1) * $limit;

$where = "1=1";
$params = [];
if ($hledat !== '') {
    $where .= " AND (jmeno LIKE ? OR prijmeni LIKE ? OR firma LIKE ? OR email LIKE ? OR adresa_mesto LIKE ?)";
    $like = "%$hledat%";
    $params = array_merge($params, [$like, $like, $like, $like, $like]);
}
if ($typ_filtr && in_array($typ_filtr, ['osoba', 'firma', 'interni_uzivatel'])) {
    $where .= " AND typ = ?";
    $params[] = $typ_filtr;
}

$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM uzivatele WHERE $where");
$stmtCount->execute($params);
$total = $stmtCount->fetchColumn();
$celkem_stranek = ceil($total / $limit);

// Ochrana proti SQL injection v řazení – povolíme jen známé sloupce
$allowed_columns = [
    'id', 'jmeno', 'prijmeni', 'firma', 'email', 'typ', 'level', 'stav',
    'dulezity', 'celkem_darovano', 'posledni_dar', 'adresa_mesto'
];
if (!in_array($razeni, $allowed_columns)) {
    $razeni = 'id';
}

$stmt = $pdo->prepare("SELECT * FROM uzivatele WHERE $where ORDER BY `$razeni` $razeni_smer, id ASC LIMIT $limit OFFSET $offset");
$stmt->execute($params);
$kontakty = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiky
$statistiky = $pdo->query("
    SELECT 
        COUNT(*) AS celkem,
        SUM(CASE WHEN typ = 'firma' THEN 1 ELSE 0 END) AS firmy,
        SUM(CASE WHEN typ = 'osoba' THEN 1 ELSE 0 END) AS osoby,
        SUM(CASE WHEN typ = 'interni_uzivatel' THEN 1 ELSE 0 END) AS interni,
        SUM(dulezity) AS dulezite,
        SUM(CASE WHEN level = 1 THEN 1 ELSE 0 END) AS level1,
        SUM(CASE WHEN level = 2 THEN 1 ELSE 0 END) AS level2,
        SUM(CASE WHEN stav = 'aktivni' THEN 1 ELSE 0 END) AS aktivni,
        SUM(CASE WHEN stav != 'aktivni' THEN 1 ELSE 0 END) AS neaktivni,
        SUM(celkem_darovano) AS celkem_daru
    FROM uzivatele
")->fetch();

// Barvy podle levelu
$level_barvy = [
    1 => '#252526', 2 => '#1e3a5f', 3 => '#3a2e1e', 4 => '#2e1e3a',
    5 => '#1e3a2e', 6 => '#3a1e2e', 7 => '#2e3a1e', 8 => '#1e2e3a',
    9 => '#3a2e3a', 10 => '#2e3a2e'
];
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>CRM – Nadačni fond 414</title>
    <link rel="stylesheet" href="css.css">
    <style>
        body { background:#1e1e1e; color:#d4d4d4; font-family:Arial, sans-serif; padding:12px; }
        .stats { display: flex; flex-wrap: wrap; gap: 4px; margin: 6px 0; }
        .stat-box { background: #2d2d2d; padding: 3px 6px; border-radius: 2px; font-size: 10px; color: #d4d4d4; }
        .excel-view { width:100%; border-collapse:collapse; margin-top:6px; overflow-x:auto; font-size:10px; }
        .excel-view th, .excel-view td { 
            padding:2px 4px; 
            vertical-align:middle; 
            white-space:nowrap; 
            color: #d4d4d4; 
            line-height: 1.2;
            border: none;
        }
        .excel-view th { background:#252525; position:sticky; top:0; cursor:pointer; font-weight:bold; }
        .editable { cursor:pointer; }
        .editable:hover { background:#3a3a3a; }
        .btn { 
            color:#d4d4d4; 
            background:#2d2d2d; 
            border:none;
            font-weight:bold; 
            padding:2px 5px; 
            text-decoration:none; 
            display:inline-block; 
            margin:0 1px; 
            font-size:10px;
            border-radius: 2px;
        }
        .btn-blue { background:#007bff; color:white; }
        .btn-green { background:#28a745; color:white; }
        .btn-purple { background:#6f42c1; color:white; }
        .btn-danger { background:#dc3545; color:white; }
        .actions-row { display: flex; gap: 4px; align-items: center; margin: 6px 0; flex-wrap: wrap; }
        .pagination { display:flex; gap:2px; margin-top:8px; flex-wrap:wrap; }
        .pagination a { font-size:10px; padding:2px 5px; }
    </style>
</head>
<body>

<h2 style="margin:0 0 6px 0;">CRM – Nadačni fond 414</h2>

<!-- Hlavní akční lišta -->
<div class="actions-row">
    <a href="novy_kontakt.php" class="btn btn-green">➕ Nový kontakt</a>
    <button type="button" class="btn btn-blue" onclick="importovatRadek()">📥 Importovat řádek</button>
    
    <form method="GET" style="display:flex; gap:4px; align-items:center; flex-wrap:wrap; margin:0;">
        <input type="text" name="q" placeholder="Hledat..." value="<?= htmlspecialchars($hledat) ?>" style="width:180px; padding:2px 4px; font-size:10px; background:#333; color:#fff; border:none; border-radius:2px;">
        <select name="typ" style="padding:2px 4px; font-size:10px; background:#333; color:#fff; border:none; border-radius:2px;">
            <option value="">Vsechny typy</option>
            <option value="osoba" <?= $typ_filtr === 'osoba' ? 'selected' : '' ?>>Osoba</option>
            <option value="firma" <?= $typ_filtr === 'firma' ? 'selected' : '' ?>>Firma</option>
            <option value="interni_uzivatel" <?= $typ_filtr === 'interni_uzivatel' ? 'selected' : '' ?>>Interni</option>
        </select>
        <button type="submit" class="btn btn-purple">Filtrovat</button>
        <?php if ($hledat || $typ_filtr): ?>
            <a href="index.php" class="btn btn-blue">Zrusit filtry</a>
        <?php endif; ?>
    </form>
</div>

<!-- Statistiky -->
<div class="stats">
    <div class="stat-box">Celkem: <strong><?= $statistiky['celkem'] ?></strong></div>
    <div class="stat-box">Firmy: <strong><?= $statistiky['firmy'] ?></strong></div>
    <div class="stat-box">Osoby: <strong><?= $statistiky['osoby'] ?></strong></div>
    <div class="stat-box">Interni: <strong><?= $statistiky['interni'] ?></strong></div>
    <div class="stat-box">Dulezite: <strong><?= $statistiky['dulezite'] ?></strong></div>
    <div class="stat-box">Aktivni: <strong><?= $statistiky['aktivni'] ?></strong></div>
    <div class="stat-box">Neaktivni: <strong><?= $statistiky['neaktivni'] ?></strong></div>
    <div class="stat-box">Celkem daru: <strong><?= number_format($statistiky['celkem_daru'], 0, ',', ' ') ?> Kč</strong></div>
    <?php for ($i = 1; $i <= 10; $i++): ?>
        <div class="stat-box">Lvl <?= $i ?>: <strong><?= $statistiky["level$i"] ?? 0 ?></strong></div>
    <?php endfor; ?>
</div>

<!-- Hromadne akce + tabulka -->
<form method="POST" style="margin:6px 0;">
    <div class="actions-row">
        <button type="submit" name="hromadne_email" class="btn btn-green" 
                onclick="return confirm('Odeslat hromadny email vybranym kontaktum?')">📧 Hromadny email</button>
        <button type="submit" name="hromadne_smazat" class="btn btn-danger" 
                onclick="return confirm('Smazat vybrane kontakty?')">🗑️ Smazat</button>
    </div>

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
            <tbody id="kontakty-tbody">
                <!-- Dočasný řádek pro import -->
                <tr id="import-row" style="display:none; background:#1e3a5f !important;">
                    <td><input type="checkbox" disabled></td>
                    <?php if (!empty($hlavicky)): ?>
                        <?php foreach ($hlavicky as $sloupec): ?>
                            <td class="editable import-cell" 
                                data-col="<?= htmlspecialchars($sloupec) ?>"
                                contenteditable="true"
                                onpaste="handlePaste(event)"
                                onkeydown="if(event.key==='Enter'){ulozNovyZaznam(); event.preventDefault();}"></td>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <td>
                        <button type="button" class="btn btn-green" onclick="ulozNovyZaznam()">Uložit nový</button>
                        <button type="button" class="btn btn-danger" onclick="zrusitImport()">Zrušit</button>
                    </td>
                </tr>

                <!-- Stávající kontakty -->
                <?php foreach ($kontakty as $k): 
                    $level = isset($k['level']) ? (int)$k['level'] : 1;
                    $bg = $level_barvy[$level] ?? '#252526';
                ?>
                    <tr style="background-color: <?= $bg ?> !important; border-bottom: 1px solid #333;">
                        <td><input type="checkbox" name="vybrane_id[]" value="<?= (int)$k['id'] ?>" class="row-checkbox"></td>
                        <?php foreach ($hlavicky as $sloupec): ?>
                            <?php if ($sloupec === 'id'): ?>
                                <td>
                                    <a href="detail.php?id=<?= (int)$k['id'] ?>" style="color:#d4d4d4; text-decoration:underline;"><?= (int)$k['id'] ?></a>
                                </td>
                            <?php else: ?>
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
                                    } elseif ($sloupec === 'celkem_darovano' || $sloupec === 'posledni_dar') {
                                        echo $hodnota ? number_format($hodnota, 2, ',', ' ') : '0,00';
                                    } else {
                                        echo htmlspecialchars($hodnota);
                                    }
                                    ?>
                                </td>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <td>
                            <a href="detail.php?id=<?= (int)$k['id'] ?>" class="btn btn-sm btn-purple">Detail</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</form>

<!-- Strankovani -->
<?php if ($celkem_stranek > 1): ?>
    <div class="pagination">
        <?php for ($i = max(1, $stranka - 3); $i <= min($celkem_stranek, $stranka + 3); $i++): ?>
            <a href="?page=<?= $i ?>&q=<?= urlencode($hledat) ?>&typ=<?= htmlspecialchars($typ_filtr) ?>&sort=<?= urlencode($razeni) ?>&dir=<?= $razeni_smer ?>" 
               class="btn <?= $i === $stranka ? 'btn-purple' : 'btn-blue' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<script>
document.getElementById('select-all').addEventListener('change', function() {
    document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = this.checked);
});

// Import řádku
function importovatRadek() {
    document.getElementById('import-row').style.display = '';
    const firstCell = document.querySelector('#import-row .import-cell');
    if (firstCell) firstCell.focus();
}

function zrusitImport() {
    document.getElementById('import-row').style.display = 'none';
    document.querySelectorAll('#import-row .import-cell').forEach(cell => cell.innerText = '');
}

// Zpracuje vložení z Excelu (tabulátory)
function handlePaste(e) {
    e.preventDefault();
    const text = (e.clipboardData || window.clipboardData).getData('text');
    const lines = text.split('\n');
    if (lines.length > 0) {
        const cells = lines[0].split('\t');
        const importCells = document.querySelectorAll('#import-row .import-cell');
        cells.forEach((cell, i) => {
            if (importCells[i]) {
                importCells[i].innerText = cell.trim();
            }
        });
    }
}

// Uloží nový záznam
function ulozNovyZaznam() {
    const cells = document.querySelectorAll('#import-row .import-cell');
    const data = {};
    cells.forEach(cell => {
        const col = cell.dataset.col;
        data[col] = cell.innerText.trim();
    });

    fetch('uloz_novy_zaznam.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
    .then(res => res.json())
    .then(result => {
        if (result.ok) {
            alert('✅ Nový kontakt uložen.');
            zrusitImport();
            setTimeout(() => location.reload(), 300);
        } else {
            alert('❌ Chyba: ' + (result.error || 'Neznámá chyba'));
        }
    })
    .catch(err => {
        alert('❌ Chyba při ukládání: ' + err.message);
    });
}

// Uložení existujícího záznamu
function ulozZmenu(el) {
    const id = el.dataset.id;
    const col = el.dataset.col;
    const value = el.innerText.trim();
    
    fetch('uloz_zmenu.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id, col, value})
    })
    .then(res => res.json())
    .then(data => {
        if (data.ok) {
            el.style.backgroundColor = '#28a745';
            setTimeout(() => el.style.backgroundColor = '', 500);
        } else {
            el.style.backgroundColor = '#dc3545';
            setTimeout(() => el.style.backgroundColor = '', 800);
        }
    })
    .catch(() => {
        el.style.backgroundColor = '#dc3545';
        setTimeout(() => el.style.backgroundColor = '', 800);
    });
}
</script>

</body>
</html>