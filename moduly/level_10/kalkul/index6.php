<?php
/*
Postav investiční model kalkulaci s nulovým vkladem podle této strategie:

FÁZE 1:
1. NFO zakoupí první byt (č. 1) za 3 500 000 Kč prostřednictvím stavebního spoření (úvěr bez zástavy).
2. Petr Zeman (FO) prodá 8 bytů a vloží 8 × 3 500 000 Kč = 28 000 000 Kč do NFO jako vklad zakladatele (daňově neutrální).
3. NFO tyto vklady použije k nákupu bytů č. 2–9 ZA HOTOVOST.
4. Po prodeji 8. bytu NFO doplatí úvěr na byt č. 1 → portfolio bytů je bez dluhu.

FÁZE 2:
5. Petr Zeman prodá rodinný dům (RD) za 10 000 000 Kč a vloží částku do NFO.
6. NFO zakoupí RD ZA HOTOVOST a využije jej pro sociální poslání (např. azylový dům).
7. RD se nepronajímá → nájem = 0 Kč, ale hodnota roste o 7 %/rok.

VÝSLEDEK:
- 9 bytů (nájemné) + 1 RD (sociální využití)
- Žádné splátky od roku doplacení
- Cash flow = nájem ze všech bytů
- Celková hodnota portfolia = byty + RD

PARAMETRY:
- Cena bytu: 3 500 000 Kč
- Cena RD: 10 000 000 Kč
- Nájem/byt: 12 000 Kč/měsíc
- Nájem RD: 0 Kč (sociální využití)
- Inflace/apreciace: 7 %
- Úrok na byt č. 1: 6 %, splatnost 30 let
- Rok doplacení úvěru: nastavitelný (1–20)

VÝSTUP:
Přehled vývoje portfolia na 20 let:
Rok | cash flow | nájemné | splátky | inflace | výnosy | hodnota portfolia

POŽADAVKY:
- Interaktivní PHP simulátor
- Automatické přepočítání
- Textový výstup v <pre>, dark theme, monospace
- CSS externě v `css.css`
*/

$default = [
    'cena_bytu' => 3500000,
    'cena_rd' => 10000000,
    'splatnost' => 30,
    'urok' => 6.0,
    'najem' => 12000,
    'inflace' => 7.0,
    'm2' => 60,
    'rok_doplatku' => 1,
];

$params = array_merge($default, $_POST ?: []);

$inflace = $params['inflace'] / 100;
$urok = $params['urok'] / 100;
$rok_doplatku = min(20, max(1, (int)$params['rok_doplatku']));

// Úvěr jen na byt č. 1
$uvěr_byt1 = $params['cena_bytu'];
$m = $params['splatnost'] * 12;
$i = $urok / 12;
if ($i == 0) {
    $splátka_měsíčně = $uvěr_byt1 / $m;
} else {
    $splátka_měsíčně = $uvěr_byt1 * ($i * pow(1 + $i, $m)) / (pow(1 + $i, $m) - 1);
}
$splátka_ročně = $splátka_měsíčně * 12;

$najem_ročně_na_byt = $params['najem'] * 12;
$pocet_bytu = 9;
$ma_rd = true; // pevně ano

// === Vývoj na 20 let ===
$data = [];
$kumul_cashflow = 0;

for ($rok = 0; $rok <= 20; $rok++) {
    $cena_bytu_rok = $params['cena_bytu'] * pow(1 + $inflace, $rok);
    $cena_rd_rok = $params['cena_rd'] * pow(1 + $inflace, $rok);
    
    $hodnota_bytu = $pocet_bytu * $cena_bytu_rok;
    $hodnota_rd = $ma_rd ? $cena_rd_rok : 0;
    $hodnota_portfolia = $hodnota_bytu + $hodnota_rd;

    if ($rok == 0) {
        $cashflow = -$uvěr_byt1;
        $najem_celkem = 0;
        $splatky_celkem = 0;
        $vynosy = 0;
    } else {
        $najem_celkem = $pocet_bytu * $najem_ročně_na_byt * pow(1 + $inflace, $rok - 1);
        $splatky_celkem = ($rok < $rok_doplatku) ? $splátka_ročně : 0;
        $vynosy = $najem_celkem; // RD = 0 Kč nájem
        $cashflow = $vynosy - $splatky_celkem;
    }

    $kumul_cashflow += $cashflow;

    $data[$rok] = [
        'cashflow' => $cashflow,
        'najem' => $najem_celkem,
        'splatky' => $splatky_celkem,
        'inflace_kumul' => pow(1 + $inflace, $rok) - 1,
        'vynosy' => $vynosy,
        'hodnota_portfolia' => $hodnota_portfolia,
    ];
}

$shrnuti = "Fáze 1: 9 bytů (postupný převod) | Fáze 2: rodinný dům za 10 M Kč (sociální využití)";
$shrnuti_esg = "ESG: 9 bytů + RD pro sociální poslání → maximální dopad, nulový dluh, plná podpora bank";
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Investiční model – Fáze 1 + Fáze 2 (RD)</title>
    <link rel="stylesheet" href="css.css">
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('simForm');
            const inputs = form.querySelectorAll('input');
            inputs.forEach(input => {
                input.addEventListener('input', () => form.submit());
            });
        });
    </script>
</head>
<body>
<form id="simForm" method="post">
    Cena bytu: <input type="number" name="cena_bytu" value="<?= $params['cena_bytu'] ?>" step="10000"><br>
    Cena rodinného domu: <input type="number" name="cena_rd" value="<?= $params['cena_rd'] ?>" step="100000"><br>
    Splatnost úvěru (roky): <input type="number" name="splatnost" value="<?= $params['splatnost'] ?>"><br>
    Úrok (%): <input type="number" name="urok" value="<?= $params['urok'] ?>" step="0.1"><br>
    Nájem/měsíc (byt): <input type="number" name="najem" value="<?= $params['najem'] ?>"><br>
    Inflace/apreciace (%): <input type="number" name="inflace" value="<?= $params['inflace'] ?>" step="0.1"><br>
    Rok doplacení úvěru: <input type="number" name="rok_doplatku" value="<?= $params['rok_doplatku'] ?>" min="1" max="20"><br>
    m² bytu: <input type="number" name="m2" value="<?= $params['m2'] ?>" readonly> (info)<br><br>

    <pre class="output">
<?= $shrnuti ?>
<?= $shrnuti_esg ?>

PŘEHLED VÝVOJE PORTFOLIA (9 bytů + 1 RD)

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


KUMULATIVNÍ CASH FLOW (20 let): <?= number_format($kumul_cashflow, 0, ',', ' ') ?> Kč
Hodnota RD (rok 20): <?= number_format($params['cena_rd'] * pow(1 + $inflace, 20), 0, ',', ' ') ?> Kč

💡 Od roku <?= $rok_doplatku ?>: žádné splátky → cash flow = nájem ze 9 bytů
💡 RD je využíván pro sociální poslání → nájem = 0 Kč, ale zvyšuje ESG hodnotu
    </pre>
</form>
</body>
</html>