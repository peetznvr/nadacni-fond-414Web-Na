<?php
// === NULOVÁ VARIANTA – PŘEDVYPLNĚNÉ HODNOTY ===
$defaults = [
    'byt_cena' => 3500000,
    'byt_plocha' => 60,
    'najem_start' => 12000,
    'inflace' => 7,
    'urok' => 6,
    'splatnost' => 30,
    'ltv' => 90,
    'pocet_cyklu' => 10,
    'rychlost_cyklu' => 1.2,
    'nklady_pece_rok' => 1271070
];

$params = [];
foreach ($defaults as $key => $value) {
    $params[$key] = isset($_POST[$key]) ? floatval($_POST[$key]) : $value;
}

// Výpočet hypotéky a splátky
$ltv = $params['ltv'] / 100;
$hypoteka_na_5_bytu = 5 * $params['byt_cena'] * $ltv;
$urok_rocne = $params['urok'] / 100;
$mesicni_urok = $urok_rocne / 12;
$splatnost_mesice = $params['splatnost'] * 12;

// Ošetření nulového úroku
if ($mesicni_urok == 0) {
    $spl = $hypoteka_na_5_bytu / $splatnost_mesice;
} else {
    $spl = $hypoteka_na_5_bytu * ($mesicni_urok * pow(1 + $mesicni_urok, $splatnost_mesice)) / (pow(1 + $mesicni_urok, $splatnost_mesice) - 1);
}

$celkova_splatka = $spl * $params['pocet_cyklu'];

// Portfolio po 1 roce
$pocet_bytu = 5 * $params['pocet_cyklu'];
$pocet_n = $params['pocet_cyklu'];
$celkem_nemovitosti = $pocet_bytu + $pocet_n;
$hodnota_portfolia_rok1 = $celkem_nemovitosti * $params['byt_cena'];
$dluh_rok1 = $hypoteka_na_5_bytu * $params['pocet_cyklu'];

// Vývoj po 20 letech
$inflace = $params['inflace'] / 100;
$hodnota_20 = $hodnota_portfolia_rok1 * pow(1 + $inflace, 19);
$najem_rok1 = $pocet_bytu * $params['najem_start'] * 12;
$najem_20 = $najem_rok1 * pow(1 + $inflace, 19);
$nklady_pece_20 = $params['nklady_pece_rok'] * pow(1 + $inflace, 19);

$cashflow_rok1 = $najem_rok1 - ($celkova_splatka * 12);
$cashflow_20 = $najem_20 - ($celkova_splatka * 12);

$kryti_rok1 = $params['nklady_pece_rok'] > 0 ? ($najem_rok1 / $params['nklady_pece_rok'] * 100) : 0;
$kryti_20 = $nklady_pece_20 > 0 ? ($najem_20 / $nklady_pece_20 * 100) : 0;

$plocha_celkem = $celkem_nemovitosti * $params['byt_plocha'];
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>NF 414 – Nulová varianta</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f9f9f9; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h1 { color: #2c3e50; text-align: center; }
        h2 { color: #3498db; margin-top: 25px; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #ecf0f1; }
        .number { text-align: right; }
        .positive { color: green; }
        .negative { color: red; }
        form { background: #f8f9fa; padding: 15px; border-radius: 6px; margin: 20px 0; }
        label { display: inline-block; width: 220px; font-weight: bold; }
        input { width: 120px; padding: 5px; margin: 5px 10px 5px 0; }
        button { background: #3498db; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #2980b9; }
        @media print {
            form, button { display: none; }
            body { background: white; }
            .container { box-shadow: none; }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>🚀 Nulová varianta – NF 414</h1>
    <p><em>Model: 0 Kč vkladu → 10 cyklů za 1 rok → růst 20 let</em></p>

    <form method="POST">
        <h2>⚙️ Vstupní parametry</h2>
        <label>Cena 1 bytu (Kč):</label> <input type="number" name="byt_cena" value="<?= intval($params['byt_cena']) ?>"><br>
        <label>Podlahová plocha (m²):</label> <input type="number" name="byt_plocha" value="<?= $params['byt_plocha'] ?>"><br>
        <label>Počáteční nájem (Kč/měsíc):</label> <input type="number" name="najem_start" value="<?= $params['najem_start'] ?>"><br>
        <label>Inflace / apreciace (%):</label> <input type="number" step="0.1" name="inflace" value="<?= $params['inflace'] ?>"><br>
        <label>Úrok hypotéky (%):</label> <input type="number" step="0.1" name="urok" value="<?= $params['urok'] ?>"><br>
        <label>Splatnost (let):</label> <input type="number" name="splatnost" value="<?= $params['splatnost'] ?>"><br>
        <label>LTV hypotéky (%):</label> <input type="number" name="ltv" value="<?= $params['ltv'] ?>"><br>
        <label>Počet cyklů (za rok):</label> <input type="number" name="pocet_cyklu" value="<?= $params['pocet_cyklu'] ?>"><br>
        <label>Rychlost cyklu (měsíce):</label> <input type="number" step="0.1" name="rychlost_cyklu" value="<?= $params['rychlost_cyklu'] ?>"><br>
        <label>Náklady na péči (Kč/rok):</label> <input type="number" name="nklady_pece_rok" value="<?= intval($params['nklady_pece_rok']) ?>"><br>
        <button type="submit">🔁 Přepočítat</button>
    </form>

    <h2>📊 Výsledky po 1 roce (10 cyklů)</h2>
    <table>
        <tr><th>Parametr</th><th>Hodnota</th></tr>
        <tr><td>Počet nájemních bytů</td><td class="number"><?= $pocet_bytu ?></td></tr>
        <tr><td>Celkem nemovitostí (vč. N)</td><td class="number"><?= $celkem_nemovitosti ?></td></tr>
        <tr><td>Celková podlahová plocha</td><td class="number"><?= number_format($plocha_celkem, 0, ',', ' ') ?> m²</td></tr>
        <tr><td>Hodnota portfolia</td><td class="number"><?= number_format($hodnota_portfolia_rok1, 0, ',', ' ') ?> Kč</td></tr>
        <tr><td>Celkový dluh</td><td class="number"><?= number_format($dluh_rok1, 0, ',', ' ') ?> Kč</td></tr>
        <tr><td>Měsíční splátky</td><td class="number"><?= number_format($celkova_splatka, 0, ',', ' ') ?> Kč</td></tr>
        <tr><td>Roční nájem</td><td class="number"><?= number_format($najem_rok1, 0, ',', ' ') ?> Kč</td></tr>
        <tr><td>Roční cash flow</td><td class="number <?= $cashflow_rok1 >= 0 ? 'positive' : 'negative' ?>"><?= number_format($cashflow_rok1, 0, ',', ' ') ?> Kč</td></tr>
        <tr><td>Krytí nákladů na péči</td><td class="number"><?= number_format($kryti_rok1, 0, ',', ' ') ?> %</td></tr>
    </table>

    <h2>📈 Prognóza po 20 letech</h2>
    <table>
        <tr><th>Parametr</th><th>Hodnota</th></tr>
        <tr><td>Hodnota portfolia</td><td class="number"><?= number_format($hodnota_20, 0, ',', ' ') ?> Kč</td></tr>
        <tr><td>Roční nájem</td><td class="number"><?= number_format($najem_20, 0, ',', ' ') ?> Kč</td></tr>
        <tr><td>Roční náklady na péči</td><td class="number"><?= number_format($nklady_pece_20, 0, ',', ' ') ?> Kč</td></tr>
        <tr><td>Roční cash flow</td><td class="number <?= $cashflow_20 >= 0 ? 'positive' : 'negative' ?>"><?= number_format($cashflow_20, 0, ',', ' ') ?> Kč</td></tr>
        <tr><td>Krytí nákladů na péči</td><td class="number"><?= number_format($kryti_20, 0, ',', ' ') ?> %</td></tr>
    </table>

    <p style="text-align:center; margin-top: 30px;">
        <button onclick="window.print()">🖨️ Vytisknout</button>
    </p>
</div>
</body>
</html>