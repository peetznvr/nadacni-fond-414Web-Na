<?php
/*
Postav investiční model kalkulaci s nulovým vkladem a opakovatelnými cykly pomocí checkbox. Cyklus 1: pořízením úvěru ze stavebního spoření, které nepožaduje zástavu z pořizované nemovitosti, tato nemovitost poslouží jako zástava k dalším úvěrům, přidej výpočet, cena bytu, zástavy, děleno(roletka) 1, 2, 3 – 20 = výše úvěru přl LTV.

Model započítá zvýhodněními pro neziskovou organizaci, která nalezneme.

Parametry:
Cena bytu: 3 500 000
Splatnost: 30leté splácení hypotéky,
Úrok: 6 % úrok
LTV: 90 %
Nájem/byt: 12 000
Inflace/apreciace: 7%
Počet cyklů: 10
m2 byt: 60 (jen pro info)

Stávající portfolio: 9 bytů (8 obsazených), splacené, bez zástav → generují cash flow cca 100 000 Kč/rok (nebo 8×12 000 = 96 000 Kč/rok). Přidej checkbox pro započtení/nezapocetí tohoto portfolia.

Chci přehled vývoje portfolia na 20 let:
Rok | cash flow | nájemné | splátky | inflace | výnosy | hodnota portfolia

Vytvoř interaktivní PHP simulátor pro s následujícími požadavky, výpočet se musí automaticky přepočíst při změně jakéhokoliv z údajů bez tlačítka „Přepočítat“. Žádné HTML tabulky, rámečky buňky – pouze textový výstup. Dark theme + CSS externě v `css.css` Písmo sjednoceno na 14px. Zvýraznění tučně či kurzíva, přesně ve stylu moderního dark theme editoru – jako ve VS Code s tmavým tématem.

Požadavky: Pozadí kódu: černé Písmo: monospace (např. Fira Code nebo Consolas), velikost cca 12px. Řádky musí být těsně pod sebou – žádné mezery! Použij `line-height: 1.1` nebo méně. Výsledek musí vypadat kompaktně, profesionálně a bez zbytečných mezer mezi řádky – přesně jako v profesionálním kódovém editoru s dark mode.
*/

$default = [
    'cena_bytu' => 3500000,
    'splatnost' => 30,
    'urok' => 6.0,
    'ltv' => 90,
    'najem' => 12000,
    'inflace' => 7.0,
    'pocet_cyklu' => 10,
    'm2' => 60,
    'roletka' => 1,
    // Checkbox pro stávající portfolio
    'stavajici_pouzit' => 'on', // default = zapnuto
    'stavajici_byty' => 9,
    'stavajici_obsazeno' => 8,
];

$params = array_merge($default, $_POST ?: []);

// Konverze checkboxu
$stavajici_pouzit = isset($params['stavajici_pouzit']) && $params['stavajici_pouzit'] === 'on';

$ltv_factor = $params['ltv'] / 100;
$inflace = $params['inflace'] / 100;
$urok = $params['urok'] / 100;
$pocet_novych_bytu = (int)$params['pocet_cyklu'];

$stavajici_byty = (int)$params['stavajici_byty'];
$stavajici_obsazeno = min($stavajici_byty, (int)$params['stavajici_obsazeno']);

// Úvěr na 1 nový byt
$uvver_na_byt = $params['cena_bytu'] * $ltv_factor;
$uvver_upraveny = $uvver_na_byt / max(1, min(20, $params['roletka']));

// Hypotéka – měsíční splátka na 1 nový byt
$m = $params['splatnost'] * 12;
$i = $urok / 12;
if ($i == 0) {
    $splátka_měsíčně = $uvver_upraveny / $m;
} else {
    $splátka_měsíčně = $uvver_upraveny * ($i * pow(1 + $i, $m)) / (pow(1 + $i, $m) - 1);
}
$splátka_ročně_na_byt = $splátka_měsíčně * 12;

$najem_ročně_na_byt = $params['najem'] * 12;

// Data pro 20 let
$data = [];
for ($rok = 0; $rok <= 20; $rok++) {
    $cena_bytu_rok = $params['cena_bytu'] * pow(1 + $inflace, $rok);

    // Stávající portfolio – pokud je povoleno
    if ($stavajici_pouzit) {
        $hodnota_stavajici = $stavajici_byty * $cena_bytu_rok;
        $najem_stavajici = ($rok == 0) ? 0 : $stavajici_obsazeno * $najem_ročně_na_byt * pow(1 + $inflace, $rok - 1);
        $cashflow_stavajici = $najem_stavajici; // žádné splátky
    } else {
        $hodnota_stavajici = 0;
        $najem_stavajici = 0;
        $cashflow_stavajici = 0;
    }

    // Nové byty
    $hodnota_novych = $pocet_novych_bytu * $cena_bytu_rok;
    $hodnota_portfolia = $hodnota_stavajici + $hodnota_novych;

    if ($rok == 0) {
        $najem_novych = 0;
        $celkove_splatky = 0;
        $vynosy = 0;
        $cashflow = -$uvver_upraveny * $pocet_novych_bytu + $cashflow_stavajici;
        $splatky_na_byt = 0;
    } else {
        $najem_novych = $pocet_novych_bytu * $najem_ročně_na_byt * pow(1 + $inflace, $rok - 1);
        $splatky_na_byt = $splátka_ročně_na_byt;
        $celkove_splatky = $splatky_na_byt * $pocet_novych_bytu;
        $vynosy = $najem_stavajici + $najem_novych;
        $cashflow = $vynosy - $celkove_splatky;
    }

    $data[$rok] = [
        'cashflow' => $cashflow,
        'najem' => $najem_novych,
        'splatky' => $splatky_na_byt,
        'inflace_kumul' => pow(1 + $inflace, $rok) - 1,
        'vynosy' => $vynosy,
        'hodnota_portfolia' => $hodnota_portfolia,
    ];
}

$shrnuti_stavajici = $stavajici_pouzit 
    ? "Stávající portfolio: {$stavajici_byty} bytů ({$stavajici_obsazeno} obsazených) → započteno" 
    : "Stávající portfolio: NEZAPOČTENO";
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Investiční model – nulový vklad + stávající portfolio</title>
    <link rel="stylesheet" href="css.css">
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('simForm');
            const inputs = form.querySelectorAll('input, select, checkbox');
            inputs.forEach(input => {
                input.addEventListener('input', () => form.submit());
            });
        });
    </script>
</head>
<body>
<form id="simForm" method="post">
    Cena bytu: <input type="number" name="cena_bytu" value="<?= $params['cena_bytu'] ?>" step="10000"><br>
    Splatnost (roky): <input type="number" name="splatnost" value="<?= $params['splatnost'] ?>"><br>
    Úrok (%): <input type="number" name="urok" value="<?= $params['urok'] ?>" step="0.1"><br>
    LTV (%): <input type="number" name="ltv" value="<?= $params['ltv'] ?>" min="0" max="100"><br>
    Nájem/měsíc: <input type="number" name="najem" value="<?= $params['najem'] ?>"><br>
    Inflace/apreciace (%): <input type="number" name="inflace" value="<?= $params['inflace'] ?>" step="0.1"><br>
    Počet nových cyklů: <input type="number" name="pocet_cyklu" value="<?= $params['pocet_cyklu'] ?>" min="0" max="20"><br>
    m² bytu: <input type="number" name="m2" value="<?= $params['m2'] ?>" readonly> (info)<br>
    Děleno (roletka 1–20): <select name="roletka"><?php
        for ($i = 1; $i <= 20; $i++) {
            echo "<option value='$i'" . ($params['roletka'] == $i ? ' selected' : '') . ">$i</option>";
        }
    ?></select><br><br>

    <label>
        <input type="checkbox" name="stavajici_pouzit" <?= $stavajici_pouzit ? 'checked' : '' ?>> Započíst stávající portfolio (9 bytů, 8 obsazených)
    </label><br><br>

    <pre class="output">
<?= $shrnuti_stavajici ?>

PŘEHLED VÝVOJE PORTFOLIA (<?= $params['pocet_cyklu'] ?> nových bytů<?= $stavajici_pouzit ? ' + stávajících' : '' ?>)

Rok   Cash flow         Nájemné        Splátky        Inflace     Výnosy          Hodnota portfolia

<?= implode("\n", array_map(function($rok, $row) {
    $cf = str_pad(number_format($row['cashflow'], 0, ',', ' '), 14, ' ', STR_PAD_LEFT);
    $najem = str_pad(number_format($row['najem'], 0, ',', ' '), 12, ' ', STR_PAD_LEFT);
    $splatky = str_pad(number_format($row['splatky'], 0, ',', ' '), 12, ' ', STR_PAD_LEFT);
    $inflace = str_pad(sprintf("%.1f%%", $row['inflace_kumul'] * 100), 9, ' ', STR_PAD_LEFT);
    $vynosy = str_pad(number_format($row['vynosy'], 0, ',', ' '), 14, ' ', STR_PAD_LEFT);
    $hodnota = str_pad(number_format($row['hodnota_portfolia'], 0, ',', ' '), 18, ' ', STR_PAD_LEFT);
    return sprintf("%2d    %s    %s    %s    %s    %s    %s", $rok, $cf, $najem, $splatky, $inflace, $vynosy, $hodnota);
}, array_keys($data), $data)) ?>

    </pre>
</form>
</body>
</html>