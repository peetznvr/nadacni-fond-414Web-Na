<?php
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
$pocet_bytu = (int)$params['pocet_cyklu'];

// Úvěr na 1 byt
$uvver_na_byt = $params['cena_bytu'] * $ltv_factor;
$uvver_upraveny = $uvver_na_byt / max(1, min(20, $params['roletka']));

// Hypotéka – měsíční splátka
$m = $params['splatnost'] * 12;
$i = $urok / 12;
if ($i == 0) {
    $splátka_měsíčně = $uvver_upraveny / $m;
} else {
    $splátka_měsíčně = $uvver_upraveny * ($i * pow(1 + $i, $m)) / (pow(1 + $i, $m) - 1);
}
$splátka_ročně = $splátka_měsíčně * 12;

$najem_ročně_na_byt = $params['najem'] * 12;

// Data pro 20 let
$data = [];
for ($rok = 0; $rok <= 20; $rok++) {
    if ($rok == 0) {
        $najem_r = 0;
        $splatky_r = 0;
        $vynosy = 0;
        $cashflow = -$uvver_upraveny * $pocet_bytu; // počáteční výdej = úvěr na všechny byty
        $hodnota_portfolia = $params['cena_bytu'] * $pocet_bytu;
    } else {
        $najem_r = $najem_ročně_na_byt * pow(1 + $inflace, $rok - 1);
        $splatky_r = $splátka_ročně;
        $vynosy = $najem_r * $pocet_bytu;
        $celkove_splatky = $splatky_r * $pocet_bytu;
        $cashflow = $vynosy - $celkove_splatky;
        $hodnota_portfolia = $params['cena_bytu'] * $pocet_bytu * pow(1 + $inflace, $rok);
    }
    $data[$rok] = [
        'cashflow' => $cashflow,
        'najem' => $najem_r,
        'splatky' => $splatky_r,
        'inflace_kumul' => pow(1 + $inflace, $rok) - 1,
        'vynosy' => $vynosy,
        'hodnota_portfolia' => $hodnota_portfolia,
    ];
}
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
PŘEHLED VÝVOJE PORTFOLIA (<?= $pocet_bytu ?> bytů, 20 let):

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