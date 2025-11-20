<?php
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
    'nklady_pece_rok' => 1271070,
    'show_info' => isset($_POST['show_info']) ? 1 : 0
];

$params = [];
foreach ($defaults as $key => $value) {
    $params[$key] = isset($_POST[$key]) ? floatval($_POST[$key]) : $value;
}

$ltv = $params['ltv'] / 100;
$hypoteka_na_5_bytu = 5 * $params['byt_cena'] * $ltv;
$urok_rocne = $params['urok'] / 100;
$mesicni_urok = $urok_rocne / 12;
$splatnost_mesice = $params['splatnost'] * 12;

if ($mesicni_urok == 0) {
    $spl = $hypoteka_na_5_bytu / $splatnost_mesice;
} else {
    $spl = $hypoteka_na_5_bytu * ($mesicni_urok * pow(1 + $mesicni_urok, $splatnost_mesice)) / (pow(1 + $mesicni_urok, $splatnost_mesice) - 1);
}

$celkova_splatka = $spl * $params['pocet_cyklu'];
$pocet_bytu = 5 * $params['pocet_cyklu'];
$pocet_n = $params['pocet_cyklu'];
$celkem_nemovitosti = $pocet_bytu + $pocet_n;
$hodnota_portfolia_rok1 = $celkem_nemovitosti * $params['byt_cena'];
$dluh_rok1 = $hypoteka_na_5_bytu * $params['pocet_cyklu'];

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

// Know-how poznámky
$info = [
    'pocet_bytu' => '5 bytů/cyklus × 10 cyklů = 50 nájemních bytů.',
    'celkem_nemovitosti' => 'Zahrnuje i 10 startovacích nemovitostí (N) získaných přes stavební spoření.',
    'plocha_celkem' => 'Průměrná velikost bytu: 60 m².',
    'hodnota_portfolia_rok1' => 'Tržní hodnota všech nemovitostí po 1 roce (bez apreciace).',
    'dluh_rok1' => 'Celkový dluh z 10 hypoték (90 % LTV na 50 bytů).',
    'celkova_splatka' => 'Měsíční splátka všech hypoték dohromady.',
    'najem_rok1' => 'Roční nájem z 50 bytů při 12 000 Kč/měsíc.',
    'cashflow_rok1' => 'Rozdíl mezi nájmem a splátkami – může být záporný v počátku.',
    'kryti_rok1' => 'Kolikrát nájem překračuje náklady na péči.',
    'hodnota_20' => 'Hodnota portfolia po 20 letech při 7 % roční apreciaci.',
    'najem_20' => 'Nájem roste spolu s inflací – zde po 20 letech.',
    'nklady_pece_20' => 'Náklady na péči rostou inflací – reálná potřeba v budoucnosti.',
    'cashflow_20' => 'Cash flow se stává kladným díky růstu nájmů.',
    'kryti_20' => 'Krytí zůstává stabilní díky paritě inflace u nájmů i nákladů.'
];
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>NF 414 – Nulová varianta</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <button class="theme-toggle" onclick="toggleTheme()">🌓 Téma</button>
    <button class="info-toggle" onclick="toggleInfo()">ℹ️ Know-how</button>

    <div class="container">
        <h1>🚀 Nulová varianta – NF 414</h1>
        <p><em>Model: 0 Kč vkladu → 10 cyklů za 1 rok → růst 20 let</em></p>

        <form method="POST" class="form-section">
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
            <label>Zobrazit know-how:</label>
            <input type="checkbox" name="show_info" <?= $params['show_info'] ? 'checked' : '' ?>>
            <button type="submit">🔁 Přepočítat</button>
        </form>

        <h2>📊 Výsledky po 1 roce (10 cyklů)</h2>
        <table>
            <tr><th>Parametr</th><th>Hodnota</th></tr>
            <tr><td>Počet nájemních bytů</td><td class="number"><?= $pocet_bytu ?></td></tr>
            <?php if ($params['show_info']): ?><tr><td colspan="2" class="info-text show"><?= $info['pocet_bytu'] ?></td></tr><?php endif; ?>
            <tr><td>Celkem nemovitostí (vč. N)</td><td class="number"><?= $celkem_nemovitosti ?></td></tr>
            <?php if ($params['show_info']): ?><tr><td colspan="2" class="info-text show"><?= $info['celkem_nemovitosti'] ?></td></tr><?php endif; ?>
            <tr><td>Celková podlahová plocha</td><td class="number"><?= number_format($plocha_celkem, 0, ',', ' ') ?> m²</td></tr>
            <?php if ($params['show_info']): ?><tr><td colspan="2" class="info-text show"><?= $info['plocha_celkem'] ?></td></tr><?php endif; ?>
            <tr><td>Hodnota portfolia</td><td class="number"><?= number_format($hodnota_portfolia_rok1, 0, ',', ' ') ?> Kč</td></tr>
            <?php if ($params['show_info']): ?><tr><td colspan="2" class="info-text show"><?= $info['hodnota_portfolia_rok1'] ?></td></tr><?php endif; ?>
            <tr><td>Celkový dluh</td><td class="number"><?= number_format($dluh_rok1, 0, ',', ' ') ?> Kč</td></tr>
            <?php if ($params['show_info']): ?><tr><td colspan="2" class="info-text show"><?= $info['dluh_rok1'] ?></td></tr><?php endif; ?>
            <tr><td>Měsíční splátky</td><td class="number"><?= number_format($celkova_splatka, 0, ',', ' ') ?> Kč</td></tr>
            <?php if ($params['show_info']): ?><tr><td colspan="2" class="info-text show"><?= $info['celkova_splatka'] ?></td></tr><?php endif; ?>
            <tr><td>Roční nájem</td><td class="number"><?= number_format($najem_rok1, 0, ',', ' ') ?> Kč</td></tr>
            <?php if ($params['show_info']): ?><tr><td colspan="2" class="info-text show"><?= $info['najem_rok1'] ?></td></tr><?php endif; ?>
            <tr><td>Roční cash flow</td><td class="number <?= $cashflow_rok1 >= 0 ? 'positive' : 'negative' ?>"><?= number_format($cashflow_rok1, 0, ',', ' ') ?> Kč</td></tr>
            <?php if ($params['show_info']): ?><tr><td colspan="2" class="info-text show"><?= $info['cashflow_rok1'] ?></td></tr><?php endif; ?>
            <tr><td>Krytí nákladů na péči</td><td class="number"><?= number_format($kryti_rok1, 0, ',', ' ') ?> %</td></tr>
            <?php if ($params['show_info']): ?><tr><td colspan="2" class="info-text show"><?= $info['kryti_rok1'] ?></td></tr><?php endif; ?>
        </table>

        <h2>📈 Prognóza po 20 letech</h2>
        <table>
            <tr><th>Parametr</th><th>Hodnota</th></tr>
            <tr><td>Hodnota portfolia</td><td class="number"><?= number_format($hodnota_20, 0, ',', ' ') ?> Kč</td></tr>
            <?php if ($params['show_info']): ?><tr><td colspan="2" class="info-text show"><?= $info['hodnota_20'] ?></td></tr><?php endif; ?>
            <tr><td>Roční nájem</td><td class="number"><?= number_format($najem_20, 0, ',', ' ') ?> Kč</td></tr>
            <?php if ($params['show_info']): ?><tr><td colspan="2" class="info-text show"><?= $info['najem_20'] ?></td></tr><?php endif; ?>
            <tr><td>Roční náklady na péči</td><td class="number"><?= number_format($nklady_pece_20, 0, ',', ' ') ?> Kč</td></tr>
            <?php if ($params['show_info']): ?><tr><td colspan="2" class="info-text show"><?= $info['nklady_pece_20'] ?></td></tr><?php endif; ?>
            <tr><td>Roční cash flow</td><td class="number <?= $cashflow_20 >= 0 ? 'positive' : 'negative' ?>"><?= number_format($cashflow_20, 0, ',', ' ') ?> Kč</td></tr>
            <?php if ($params['show_info']): ?><tr><td colspan="2" class="info-text show"><?= $info['cashflow_20'] ?></td></tr><?php endif; ?>
            <tr><td>Krytí nákladů na péči</td><td class="number"><?= number_format($kryti_20, 0, ',', ' ') ?> %</td></tr>
            <?php if ($params['show_info']): ?><tr><td colspan="2" class="info-text show"><?= $info['kryti_20'] ?></td></tr><?php endif; ?>
        </table>

        <p style="text-align:center; margin-top: 30px;" class="no-print">
            <button onclick="window.print()">🖨️ Vytisknout</button>
        </p>
    </div>

    <script>
        function getPreferredTheme() {
            const saved = sessionStorage.getItem('theme');
            if (saved) return saved;
            return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        function setTheme(theme) {
            document.documentElement.setAttribute('data-theme', theme);
            sessionStorage.setItem('theme', theme);
        }
        function toggleTheme() {
            const current = document.documentElement.getAttribute('data-theme');
            setTheme(current === 'dark' ? 'light' : 'dark');
        }
        function toggleInfo() {
            const form = document.querySelector('form');
            const checkbox = form.querySelector('input[name="show_info"]');
            checkbox.checked = !checkbox.checked;
            form.submit();
        }
        setTheme(getPreferredTheme());
    </script>
</body>
</html>