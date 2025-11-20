<?php
// Výchozí hodnoty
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
];

$params = array_merge($default, $_POST ?: []);

$ltv_factor = $params['ltv'] / 100;
$inflace = $params['inflace'] / 100;
$urok = $params['urok'] / 100;

$uvver_na_byt = $params['cena_bytu'] * $ltv_factor;
$uvver_upraveny = $uvver_na_byt / max(1, min(20, $params['roletka']));

$m = $params['splatnost'] * 12;
$i = $urok / 12;

if ($i == 0) {
    $splátka_měsíčně = $uvver_upraveny / $m;
} else {
    $splátka_měsíčně = $uvver_upraveny * ($i * pow(1 + $i, $m)) / (pow(1 + $i, $m) - 1);
}
$splátka_ročně = $splátka_měsíčně * 12;

$cashflow = [];
$najem_ročně = $params['najem'] * 12;

for ($rok = 0; $rok <= 20; $rok++) {
    if ($rok == 0) {
        $najem_r = 0;
        $spl_r = 0;
        $cf = -$uvver_upraveny;
    } else {
        $najem_r = $najem_ročně * pow(1 + $inflace, $rok - 1);
        $spl_r = $splátka_ročně;
        $cf = $najem_r - $spl_r;
    }
    $cashflow[$rok] = [
        'cashflow' => $cf,
        'najem' => $najem_r,
        'splatky' => $spl_r,
        'inflace_kumul' => pow(1 + $inflace, $rok) - 1,
    ];
}

$portfolio_hodnota = $params['cena_bytu'] * $params['pocet_cyklu'] * pow(1 + $inflace, 20);
$portfolio_najem = $najem_ročně * $params['pocet_cyklu'] * pow(1 + $inflace, 19);
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Investiční model – nulový vklad</title>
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
    Počet cyklů: <input type="number" name="pocet_cyklu" value="<?= $params['pocet_cyklu'] ?>" min="1" max="20"><br>
    m² bytu: <input type="number" name="m2" value="<?= $params['m2'] ?>" readonly> (info)<br>
    Děleno (roletka 1–20): <select name="roletka"><?php
        for ($i = 1; $i <= 20; $i++) {
            echo "<option value='$i'" . ($params['roletka'] == $i ? ' selected' : '') . ">$i</option>";
        }
    ?></select><br><br>

    <pre class="output">
ÚVĚR NA 1 BYT:
Úvěr (LTV <?= $params['ltv'] ?>%):     <?= number_format($uvver_na_byt, 0, ',', ' ') ?> Kč
Upravený úvěr (děleno <?= $params['roletka'] ?>): <?= number_format($uvver_upraveny, 0, ',', ' ') ?> Kč
Měsíční splátka:      <?= number_format($splátka_měsíčně, 0, ',', ' ') ?> Kč
Roční splátka:        <?= number_format($splátka_ročně, 0, ',', ' ') ?> Kč

VÝVOJ PORTFOLIA (<?= $params['pocet_cyklu'] ?> bytů, 20 let):
Hodnota portfolia (rok 20): <?= number_format($portfolio_hodnota, 0, ',', ' ') ?> Kč
Roční nájem (rok 20):       <?= number_format($portfolio_najem, 0, ',', ' ') ?> Kč

PŘEHLED CASH FLOW (1 byt):
Rok   Cash flow         Nájemné           Splátky          Inflace (kumul.)

<?= implode("\n", array_map(function($rok, $data) {
    $cf = str_pad(number_format($data['cashflow'], 0, ',', ' '), 14, ' ', STR_PAD_LEFT);
    $najem = str_pad(number_format($data['najem'], 0, ',', ' '), 14, ' ', STR_PAD_LEFT);
    $splatky = str_pad(number_format($data['splatky'], 0, ',', ' '), 14, ' ', STR_PAD_LEFT);
    $inflace = str_pad(sprintf("%.1f%%", $data['inflace_kumul'] * 100), 12, ' ', STR_PAD_LEFT);
    return sprintf("%2d    %s    %s    %s    %s", $rok, $cf, $najem, $splatky, $inflace);
}, array_keys($cashflow), $cashflow)) ?>

    </pre>
</form>
</body>
</html>