<?php
/*
INVESTIČNÍ STRATEGIE NFO – 3 FÁZE

FÁZE 1: Bezdlužný základ
- NFO získá 9 bytů + 1 rodinný dům (RD) za hotovost z prodeje zakladatele (FO, daňově neutrální).
- Úvěr na byt č. 1 je doplacen → nulový dluh.

FÁZE 2: ESG konsolidace
- RD využíván pro sociální poslání (nájem = 0 Kč).
- Portfolio generuje cash flow z 9 bytů.

FÁZE 3: Strategický dluh – inflační arbitráž
- NFO si úmyslně ponechá dluh na nových bytech (např. byty 10–15).
- Důvod: inflace 7 % > úrok 6 % → reálná sazba < 0 → dluh ztrácí hodnotu.
- Cíl: maximalizovat cash flow a růst portfolia při řízeném riziku.

PARAMETRY:
- Cena bytu: 3 500 000 Kč
- Cena RD: 10 000 000 Kč
- Nájem/byt: 12 000 Kč/měsíc
- Inflace: 7 %
- Úrok: 6 %
- Počet nových bytů ve Fázi 3: 0–10
- LTV ve Fázi 3: 50–90 %

VÝSTUP:
- Přehled cash flow, hodnoty portfolia, reálného dluhu
- Shrnutí inflační arbitráže
*/

$default = [
    'cena_bytu' => 3500000,
    'cena_rd' => 10000000,
    'splatnost' => 30,
    'urok' => 6.0,
    'najem' => 12000,
    'inflace' => 7.0,
    'faze3_bytu' => 5,
    'faze3_ltv' => 70,
    'rok_doplatku' => 1,
];

$params = array_merge($default, $_POST ?: []);

$inflace = $params['inflace'] / 100;
$urok = $params['urok'] / 100;
$ltv_faze3 = $params['faze3_ltv'] / 100;
$faze3_bytu = min(10, max(0, (int)$params['faze3_bytu']));
$rok_doplatku = min(20, max(1, (int)$params['rok_doplatku']));

// === Fáze 1: byt č. 1 (dočasný úvěr) ===
$uvěr_byt1 = $params['cena_bytu'];
$m = $params['splatnost'] * 12;
$i = $urok / 12;
$splátka_ročně_byt1 = 0;
if ($uvěr_byt1 > 0 && $i > 0) {
    $splátka_měsíčně = $uvěr_byt1 * ($i * pow(1 + $i, $m)) / (pow(1 + $i, $m) - 1);
    $splátka_ročně_byt1 = $splátka_měsíčně * 12;
}

// === Fáze 3: nové byty na úvěr ===
$uvěr_faze3_na_byt = $params['cena_bytu'] * $ltv_faze3;
$splátka_ročně_faze3_na_byt = 0;
if ($uvěr_faze3_na_byt > 0 && $i > 0) {
    $splátka_měsíčně_f3 = $uvěr_faze3_na_byt * ($i * pow(1 + $i, $m)) / (pow(1 + $i, $m) - 1);
    $splátka_ročně_faze3_na_byt = $splátka_měsíčně_f3 * 12;
}

$najem_ročně_na_byt = $params['najem'] * 12;
$bytu_celkem = 9 + $faze3_bytu;

// === Vývoj na 20 let ===
$data = [];
$kumul_cashflow = 0;
$dluh_pocatek = 0;

for ($rok = 0; $rok <= 20; $rok++) {
    $cena_bytu_rok = $params['cena_bytu'] * pow(1 + $inflace, $rok);
    $cena_rd_rok = $params['cena_rd'] * pow(1 + $inflace, $rok);
    $hodnota_portfolia = (9 + $faze3_bytu) * $cena_bytu_rok + $cena_rd_rok;

    if ($rok == 0) {
        $cashflow = -$uvěr_byt1 - ($uvěr_faze3_na_byt * $faze3_bytu);
        $dluh_pocatek = $uvěr_byt1 + ($uvěr_faze3_na_byt * $faze3_bytu);
        $najem_celkem = 0;
        $splatky_celkem = 0;
        $vynosy = 0;
    } else {
        // Nájem ze všech bytů (9 + fáze3)
        $najem_celkem = $bytu_celkem * $najem_ročně_na_byt * pow(1 + $inflace, $rok - 1);
        
        // Splátky: byt1 jen do roku doplacení, fáze3 trvale
        $splatky_byt1 = ($rok < $rok_doplatku) ? $splátka_ročně_byt1 : 0;
        $splatky_faze3 = $splátka_ročně_faze3_na_byt * $faze3_bytu;
        $splatky_celkem = $splatky_byt1 + $splatky_faze3;
        
        $vynosy = $najem_celkem;
        $cashflow = $vynosy - $splatky_celkem;
    }

    $kumul_cashflow += $cashflow;

    // Reálná hodnota dluhu (diskontováno inflací)
    $dluh_nominal = ($rok < $rok_doplatku ? $uvěr_byt1 : 0) + ($uvěr_faze3_na_byt * $faze3_bytu);
    $dluh_realny = $dluh_nominal / pow(1 + $inflace, $rok);

    $data[$rok] = [
        'cashflow' => $cashflow,
        'najem' => $najem_celkem,
        'splatky' => $splatky_celkem,
        'inflace_kumul' => pow(1 + $inflace, $rok) - 1,
        'vynosy' => $vynosy,
        'hodnota_portfolia' => $hodnota_portfolia,
        'dluh_realny' => $dluh_realny,
    ];
}

// === Shrnutí inflační arbitráže ===
$realna_sazba = (1 + $urok) / (1 + $inflace) - 1;
$vyhoda_popis = ($realna_sazba < 0) 
    ? "✅ Reálná úroková sazba: " . sprintf("%.2f%%", $realna_sazba * 100) . " → dluh ztrácí hodnotu rychleji než roste nájem"
    : "⚠️ Reálná sazba kladná → inflační arbitráž nefunguje";

$shrnuti_faze = "Fáze 1: 9 bytů + RD (bez dluhu) | Fáze 3: {$faze3_bytu} bytů na úvěr (LTV {$params['faze3_ltv']}%)";
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Investiční model – 3 fáze (včetně inflační arbitráže)</title>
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
    Cena RD: <input type="number" name="cena_rd" value="<?= $params['cena_rd'] ?>" step="100000"><br>
    Nájem/měsíc: <input type="number" name="najem" value="<?= $params['najem'] ?>"><br>
    Inflace (%): <input type="number" name="inflace" value="<?= $params['inflace'] ?>" step="0.1"><br>
    Úrok (%): <input type="number" name="urok" value="<?= $params['urok'] ?>" step="0.1"><br>
    Fáze 3 – počet bytů: <input type="number" name="faze3_bytu" value="<?= $params['faze3_bytu'] ?>" min="0" max="10"><br>
    Fáze 3 – LTV (%): <input type="number" name="faze3_ltv" value="<?= $params['faze3_ltv'] ?>" min="50" max="90"><br>
    Rok doplacení Fáze 1: <input type="number" name="rok_doplatku" value="<?= $params['rok_doplatku'] ?>" min="1" max="20"><br><br>

    <pre class="output">
<?= $shrnuti_faze ?>

INFLAČNÍ ARBITRÁŽ:
<?= $vyhoda_popis ?>

PŘEHLED VÝVOJE PORTFOLIA (9 + <?= $faze3_bytu ?> bytů + RD)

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
Reálná hodnota dluhu (rok 20): <?= number_format($data[20]['dluh_realny'], 0, ',', ' ') ?> Kč

💡 Strategie: Ponechat dluh jen pokud inflace > úrok → reálná sazba < 0
    </pre>
</form>
</body>
</html>