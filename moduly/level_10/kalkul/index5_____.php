<?php
/*
Postav investiční model kalkulaci s nulovým vkladem a opakovatelnými cykly (1–9 bytů).

LOGIKA:
- Byt č. 1: pořízen **ze stavebního spoření**, **bez zástavy** → banka poskytne úvěr s omezením LTV.
  → Toto omezení simulujeme pomocí **roletky (1–20)**: úvěr = (LTV × cena) / roletka
- Byty č. 2–9: pořízeny **hypotékou**, **zástavou je již vlastněný byt** → plné LTV (90 %), **bez dělení**.

PARAMETRY:
- Cena bytu: 3 500 000 Kč
- Splatnost: 30 let
- Úrok: 6 %
- LTV: 90 %
- Nájem/byt: 12 000 Kč/měsíc
- Inflace/apreciace: 7 %
- Počet cyklů: 1–9 (každý cyklus = 1 byt)
- m²: 60 (info)

VÝSTUP:
Přehled vývoje portfolia na 20 let:
Rok | cash flow | nájemné | splátky | inflace | výnosy | hodnota portfolia

POŽADAVKY:
- Interaktivní PHP simulátor
- Automatické přepočítání při změně (bez tlačítka)
- Textový výstup v <pre>, dark theme, monospace, line-height ≤ 1.1
- CSS externě v `css.css`
*/

$default = [
    'cena_bytu' => 3500000,
    'splatnost' => 30,
    'urok' => 6.0,
    'ltv' => 90,
    'najem' => 12000,
    'inflace' => 7.0,
    'pocet_cyklu' => 5, // 1–9
    'm2' => 60,
    'roletka' => 3, // ovlivňuje jen 1. byt
];

$params = array_merge($default, $_POST ?: []);

$ltv_factor = $params['ltv'] / 100;
$inflace = $params['inflace'] / 100;
$urok = $params['urok'] / 100;
$pocet_bytu = min(9, max(1, (int)$params['pocet_cyklu']));

// === Výpočet splátek pro každý byt ===
$m = $params['splatnost'] * 12;
$i = $urok / 12;

$splatky = [];
$uvěry = [];

for ($byt = 1; $byt <= $pocet_bytu; $byt++) {
    if ($byt == 1) {
        // První byt: bez zástavy → LTV omezeno roletkou
        $uvěr = ($params['cena_bytu'] * $ltv_factor) / max(1, min(20, $params['roletka']));
    } else {
        // Byty 2–9: s zástavou → plné LTV
        $uvěr = $params['cena_bytu'] * $ltv_factor;
    }
    $uvěry[$byt] = $uvěr;

    if ($i == 0) {
        $splátka_měsíčně = $uvěr / $m;
    } else {
        $splátka_měsíčně = $uvěr * ($i * pow(1 + $i, $m)) / (pow(1 + $i, $m) - 1);
    }
    $splatky[$byt] = $splátka_měsíčně * 12; // roční splátka
}

$najem_ročně_na_byt = $params['najem'] * 12;

// === Vývoj na 20 let ===
$data = [];
$kumul_cashflow = 0;

for ($rok = 0; $rok <= 20; $rok++) {
    $cena_bytu_rok = $params['cena_bytu'] * pow(1 + $inflace, $rok);
    $hodnota_portfolia = $pocet_bytu * $cena_bytu_rok;

    if ($rok == 0) {
        // Počáteční investice: součet všech úvěrů
        $cashflow = -array_sum($uvěry);
        $najem_celkem = 0;
        $splatky_celkem = 0;
        $vynosy = 0;
    } else {
        // Nájem: všechny byty jsou obsazené od roku 1
        $najem_celkem = $pocet_bytu * $najem_ročně_na_byt * pow(1 + $inflace, $rok - 1);
        $splatky_celkem = array_sum($splatky);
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
    ];
}

$shrnuti = "Portfolio: {$pocet_bytu} bytů (postupný nákup, 1. byt bez zástavy)";
$shrnuti_ltv = "1. byt: LTV upraveno roletkou ({$params['roletka']}) | Byty 2–{$pocet_bytu}: plné LTV ({$params['ltv']}%)";
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Investiční model – postupný nákup bytů</title>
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
    Splatnost (roky): <input type="number" name="splatnost" value="<?= $params['splatnost'] ?>"><br>
    Úrok (%): <input type="number" name="urok" value="<?= $params['urok'] ?>" step="0.1"><br>
    LTV (%): <input type="number" name="ltv" value="<?= $params['ltv'] ?>" min="0" max="100"><br>
    Nájem/měsíc: <input type="number" name="najem" value="<?= $params['najem'] ?>"><br>
    Inflace/apreciace (%): <input type="number" name="inflace" value="<?= $params['inflace'] ?>" step="0.1"><br>
    Počet bytů (1–9): <input type="number" name="pocet_cyklu" value="<?= $params['pocet_cyklu'] ?>" min="1" max="9"><br>
    m² bytu: <input type="number" name="m2" value="<?= $params['m2'] ?>" readonly> (info)<br>
    Roletka (1–20): <input type="number" name="roletka" value="<?= $params['roletka'] ?>" min="1" max="20"> (ovlivňuje jen 1. byt)<br><br>

    <pre class="output">
<?= $shrnuti ?>
<?= $shrnuti_ltv ?>

PŘEHLED VÝVOJE PORTFOLIA (<?= $pocet_bytu ?> bytů, postupný nákup)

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

💡 1. byt: úvěr = (<?= $params['ltv'] ?>% × <?= number_format($params['cena_bytu'], 0, ',', ' ') ?>) / <?= $params['roletka'] ?> = <?= number_format($uvěry[1], 0, ',', ' ') ?> Kč
<?php if ($pocet_bytu > 1): ?>
💡 Byty 2–<?= $pocet_bytu ?>: úvěr = <?= $params['ltv'] ?>% × <?= number_format($params['cena_bytu'], 0, ',', ' ') ?> = <?= number_format($uvěry[2], 0, ',', ' ') ?> Kč/byn
<?php endif; ?>
    </pre>
</form>
</body>
</html>