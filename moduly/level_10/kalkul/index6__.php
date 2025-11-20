<?php
/*
INVESTIČNÍ STRATEGIE NFO – 4 FÁZE

FÁZE 1: Bezdlužný základ – 9 bytů
- NFO získá 9 bytů za hotovost z prodeje zakladatele (FO, daňově neutrální).
- Všechny byty jsou bez dluhu, generují nájem.

FÁZE 2: Bezdlužný základ – rodinný dům (RD)
- NFO zakoupí RD za 10 000 000 Kč za hotovost.
- RD slouží pro sociální poslání (nájem = 0 Kč), ale zvyšuje ESG hodnotu.

FÁZE 3: První SHORT fáze – pořízení dluhu
- NFO si úmyslně pořídí dluh na 10 nových bytů nebo bytový dům.
- LTV: 50–90 % → využití nízké reálné úrokové sazby (inflace > nominální úrok).
- Cíl: vytvořit pákový efekt pro růst.

FÁZE 4: Jízda na inflační vlně
- Dluh z Fáze 3 se „nechá běžet“ – inflace 7 % ročně snižuje jeho reálnou hodnotu.
- Nájem roste s inflací, splátky zůstávají fixní → cash flow roste.
- Strategie: maximalizovat výnos z inflační arbitráže.

PARAMETRY:
- Cena bytu: 3 500 000 Kč
- m² bytu: 60 m²
- Cena RD: 10 000 000 Kč
- m² RD: 200 m²
- Cena bytového domu (BD): 35 000 000 Kč (10 bytů)
- m² BD: 600 m²
- Nájem: 12 000 Kč/měsíc/byn
- Inflace: 7 %
- Úrok: 6 %
- LTV Fáze 3: 50–90 %

VÝSTUP NA 20 LET:
Rok | cash flow | nájemné | splátky | inflace | výnosy | hodnota portfolia | podlahová plocha (m²)

POŽADAVKY:
- Interaktivní PHP simulátor
- Automatické přepočítání
- Textový výstup v <pre>, dark theme, monospace
- CSS externě v `css.css`
*/

$default = [
    'cena_bytu' => 3500000,
    'm2_bytu' => 60,
    'cena_rd' => 10000000,
    'm2_rd' => 200,
    'cena_bd' => 35000000, // bytový dům = 10 bytů
    'm2_bd' => 600,
    'najem' => 12000,
    'inflace' => 7.0,
    'urok' => 6.0,
    'ltv_faze3' => 70,
    'typ_faze3' => 'byty', // 'byty' nebo 'bd'
];

$params = array_merge($default, $_POST ?: []);

$inflace = $params['inflace'] / 100;
$urok = $params['urok'] / 100;
$ltv = $params['ltv_faze3'] / 100;
$typ_faze3 = $params['typ_faze3'];

// === Fáze 1: 9 bytů (bez dluhu) ===
$byty_faze1 = 9;
$m2_faze1 = $byty_faze1 * $params['m2_bytu'];

// === Fáze 2: RD (bez dluhu) ===
$ma_rd = true;
$m2_rd = $params['m2_rd'];

// === Fáze 3: dluh ===
if ($typ_faze3 === 'bd') {
    $byty_faze3 = 10;
    $cena_faze3 = $params['cena_bd'];
    $m2_faze3 = $params['m2_bd'];
} else {
    $byty_faze3 = 10;
    $cena_faze3 = $params['cena_bytu'] * 10;
    $m2_faze3 = $params['m2_bytu'] * 10;
}

$uvěr_faze3 = $cena_faze3 * $ltv;
$m = 30 * 12;
$i = $urok / 12;
if ($i > 0) {
    $splátka_měsíčně = $uvěr_faze3 * ($i * pow(1 + $i, $m)) / (pow(1 + $i, $m) - 1);
    $splátka_ročně = $splátka_měsíčně * 12;
} else {
    $splátka_ročně = $uvěr_faze3 / 30;
}

$najem_ročně_na_byt = $params['najem'] * 12;
$celkem_bytu = $byty_faze1 + $byty_faze3;
$celkem_m2 = $m2_faze1 + $m2_rd + $m2_faze3;

// === Vývoj na 20 let ===
$data = [];
$kumul_cashflow = 0;

for ($rok = 0; $rok <= 20; $rok++) {
    $cena_bytu_rok = $params['cena_bytu'] * pow(1 + $inflace, $rok);
    $cena_rd_rok = $params['cena_rd'] * pow(1 + $inflace, $rok);
    $cena_faze3_rok = ($typ_faze3 === 'bd' ? $params['cena_bd'] : $params['cena_bytu'] * 10) * pow(1 + $inflace, $rok);
    
    $hodnota_portfolia = 
        ($byty_faze1 * $cena_bytu_rok) + 
        ($ma_rd ? $cena_rd_rok : 0) + 
        $cena_faze3_rok;

    if ($rok == 0) {
        $cashflow = -$uvěr_faze3; // jen Fáze 3 má úvěr
        $najem_celkem = 0;
        $splatky_celkem = 0;
        $vynosy = 0;
    } else {
        $najem_celkem = $celkem_bytu * $najem_ročně_na_byt * pow(1 + $inflace, $rok - 1);
        $splatky_celkem = $splátka_ročně;
        $vynosy = $najem_celkem;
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
        'podlahova_plocha' => $celkem_m2,
    ];
}

// === Shrnutí fází ===
$faze_shrnuti = "Fáze 1: {$byty_faze1} bytů (bez dluhu)\n";
$faze_shrnuti .= "Fáze 2: rodinný dům ({$params['m2_rd']} m², bez dluhu)\n";
$faze_shrnuti .= "Fáze 3: SHORT – " . ($typ_faze3 === 'bd' ? 'bytový dům' : '10 bytů') . " na úvěr (LTV {$params['ltv_faze3']}%)\n";
$faze_shrnuti .= "Fáze 4: jízda na inflační vlně (dluh se nechává běžet)";

$realna_sazba = (1 + $urok) / (1 + $inflace) - 1;
$arbitraz = ($realna_sazba < 0) ? "✅ Inflační arbitráž AKTIVNÍ" : "⚠️ Inflační arbitráž NEFUNGUJE";
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Investiční model – 4 fáze + podlahová plocha</title>
    <link rel="stylesheet" href="css.css">
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('simForm');
            const inputs = form.querySelectorAll('input, select');
            inputs.forEach(input => {
                input.addEventListener('input', () => form.submit());
            });
        });
    </script>
</head>
<body>
<form id="simForm" method="post">
    Cena bytu: <input type="number" name="cena_bytu" value="<?= $params['cena_bytu'] ?>" step="10000"><br>
    m² bytu: <input type="number" name="m2_bytu" value="<?= $params['m2_bytu'] ?>" step="1"><br>
    Cena RD: <input type="number" name="cena_rd" value="<?= $params['cena_rd'] ?>" step="100000"><br>
    m² RD: <input type="number" name="m2_rd" value="<?= $params['m2_rd'] ?>" step="1"><br>
    Cena bytového domu: <input type="number" name="cena_bd" value="<?= $params['cena_bd'] ?>" step="100000"><br>
    m² BD: <input type="number" name="m2_bd" value="<?= $params['m2_bd'] ?>" step="1"><br>
    Nájem/měsíc/byn: <input type="number" name="najem" value="<?= $params['najem'] ?>"><br>
    Inflace (%): <input type="number" name="inflace" value="<?= $params['inflace'] ?>" step="0.1"><br>
    Úrok (%): <input type="number" name="urok" value="<?= $params['urok'] ?>" step="0.1"><br>
    LTV Fáze 3 (%): <input type="number" name="ltv_faze3" value="<?= $params['ltv_faze3'] ?>" min="50" max="90"><br>
    Typ Fáze 3: 
    <select name="typ_faze3">
        <option value="byty" <?= $typ_faze3 === 'byty' ? 'selected' : '' ?>>10 jednotlivých bytů</option>
        <option value="bd" <?= $typ_faze3 === 'bd' ? 'selected' : '' ?>>1 bytový dům (10 bytů)</option>
    </select><br><br>

    <pre class="output">
<?= $faze_shrnuti ?>

<?= $arbitraz ?> (reálná sazba: <?= sprintf("%.2f%%", $realna_sazba * 100) ?>)

PŘEHLED VÝVOJE PORTFOLIA NA 20 LET

Rok   Cash flow         Nájemné        Splátky        Inflace     Výnosy          Hodnota portfolia   Podlahová plocha

<?= implode("\n", array_map(function($rok, $row) {
    $cf = str_pad(number_format($row['cashflow'], 0, ',', ' '), 14, ' ', STR_PAD_LEFT);
    $najem = str_pad(number_format($row['najem'], 0, ',', ' '), 12, ' ', STR_PAD_LEFT);
    $splatky = str_pad(number_format($row['splatky'], 0, ',', ' '), 12, ' ', STR_PAD_LEFT);
    $inflace = str_pad(sprintf("%.1f%%", $row['inflace_kumul'] * 100), 9, ' ', STR_PAD_LEFT);
    $vynosy = str_pad(number_format($row['vynosy'], 0, ',', ' '), 14, ' ', STR_PAD_LEFT);
    $hodnota = str_pad(number_format($row['hodnota_portfolia'], 0, ',', ' '), 18, ' ', STR_PAD_LEFT);
    $plocha = str_pad($row['podlahova_plocha'] . ' m²', 16, ' ', STR_PAD_LEFT);
    return sprintf("%2d    %s    %s    %s    %s    %s    %s    %s", $rok, $cf, $najem, $splatky, $inflace, $vynosy, $hodnota, $plocha);
}, array_keys($data), $data)) ?>


KUMULATIVNÍ CASH FLOW (20 let): <?= number_format($kumul_cashflow, 0, ',', ' ') ?> Kč
Celková podlahová plocha: <?= $celkem_m2 ?> m²

💡 Fáze 4: Díky inflaci 7 % > úrok 6 % dluh ztrácí každý rok ~1% reálné hodnoty.
    </pre>
</form>
</body>
</html>