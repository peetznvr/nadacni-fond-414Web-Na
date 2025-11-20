<?php
/*
INVESTIČNÍ STRATEGIE NFO – 4 FÁZE + ESG + TOK PENĚZ

FÁZE 1: Bezdlužný základ – 9 bytů
- NFO získá 9 bytů za hotovost z prodeje zakladatele (FO, daňově neutrální).
- Všechny byty jsou bez dluhu, generují nájem.

FÁZE 2: Bezdlužný základ – rodinný dům (RD)
- NFO zakoupí RD za 10 000 000 Kč za hotovost.
- RD slouží pro sociální poslání (nájem = 0 Kč), ale zvyšuje ESG hodnotu.

FÁZE 3: První SHORT fáze – pořízení dluhu
- NFO si úmyslně pořídí dluh na 10 nových bytů nebo bytový dům (LTV 50–90 %).
- Cíl: vytvořit pákový efekt v prostředí inflace > úrok.

FÁZE 4: Jízda na inflační vlně
- Dluh se nechává běžet → inflace snižuje jeho reálnou hodnotu.
- Každých 5 let: refinancování, přeceňování, nové odhady.
- Nové úvěry → škálování, diverzifikace (komerční prostory, zelená rekonstrukce).
- Tvoří se trvalý kapitálový základ NFO.

ESG SKÓRE (0–100):
- E (Životní prostředí): rekonstrukce na nízkoenergetický standard, PV panely
- S (Sociální): sociální bydlení, azylový dům, komunitní prostory
- G (Řízení): transparentnost, nezávislá rada, audit

TOK PENĚZ:
- Prodej FO → vklad do NFO → nákup nemovitostí → nájem → cash flow → reinvestice

VÝSTUP:
- Přehled na 20 let včetně **podlahové plochy (m²)**
- ESG skóre
- Grafické schéma toku peněz
- Shrnutí Fáze 4

POŽADAVKY:
- Interaktivní PHP simulátor
- Automatické přepočítání
- Textový výstup v <pre>, dark theme, monospace, line-height: 1.1
- CSS externě v `css.css`
*/

$default = [
    'cena_bytu' => 3500000,
    'm2_bytu' => 60,
    'cena_rd' => 10000000,
    'm2_rd' => 200,
    'cena_bd' => 35000000,
    'm2_bd' => 600,
    'najem' => 12000,
    'inflace' => 7.0,
    'urok' => 6.0,
    'ltv_faze3' => 70,
    'typ_faze3' => 'byty',
    'rekonstrukce_e' => 1, // 1 = ano
];

$params = array_merge($default, $_POST ?: []);

$inflace = $params['inflace'] / 100;
$urok = $params['urok'] / 100;
$ltv = $params['ltv_faze3'] / 100;
$rekonstrukce_e = $params['rekonstrukce_e'];
$typ_faze3 = $params['typ_faze3'];

// === Fáze 1: 9 bytů ===
$byty_faze1 = 9;
$m2_faze1 = $byty_faze1 * $params['m2_bytu'];

// === Fáze 2: RD ===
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
        $cashflow = -$uvěr_faze3;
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

// === ESG SKÓRE ===
$esg = 0;

// S – Sociální (max 50 bodů)
$esg += 30; // sociální bydlení (9 bytů)
$esg += 15; // azylový dům (RD)
$esg += 5;  // komunitní využití

// E – Životní prostředí (max 30 bodů)
if ($rekonstrukce_e) {
    $esg += 20; // nízkoenergetická rekonstrukce
    $esg += 10; // PV panely / zelené technologie
}

// G – Řízení (max 20 bodů)
$esg += 15; // transparentní hospodaření
$esg += 5;  // nezávislá rada

$esg = min(100, max(0, $esg));

// === Shrnutí fází ===
$faze_shrnuti = "Fáze 1: {$byty_faze1} bytů (bez dluhu)\n";
$faze_shrnuti .= "Fáze 2: rodinný dům ({$params['m2_rd']} m², bez dluhu)\n";
$faze_shrnuti .= "Fáze 3: SHORT – " . ($typ_faze3 === 'bd' ? 'bytový dům' : '10 bytů') . " na úvěr (LTV {$params['ltv_faze3']}%)\n";
$faze_shrnuti .= "Fáze 4: jízda na inflační vlně + škálování";

$realna_sazba = (1 + $urok) / (1 + $inflace) - 1;
$arbitraz = ($realna_sazba < 0) ? "✅ Inflační arbitráž AKTIVNÍ" : "⚠️ Inflační arbitráž NEFUNGUJE";
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Investiční model – 4 fáze + ESG + tok peněz</title>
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
    <label><input type="checkbox" name="rekonstrukce_e" value="1" <?= $rekonstrukce_e ? 'checked' : '' ?>> ESG: zelená rekonstrukce (PV, nízkoenergie)</label><br>
    Typ Fáze 3: 
    <select name="typ_faze3">
        <option value="byty" <?= $typ_faze3 === 'byty' ? 'selected' : '' ?>>10 jednotlivých bytů</option>
        <option value="bd" <?= $typ_faze3 === 'bd' ? 'selected' : '' ?>>1 bytový dům (10 bytů)</option>
    </select><br><br>

    <pre class="output">
<?= $faze_shrnuti ?>

<?= $arbitraz ?> (reálná sazba: <?= sprintf("%.2f%%", $realna_sazba * 100) ?>)

ESG SKÓRE: <?= $esg ?>/100
<?php if ($esg >= 80): ?>🟢 Vynikající – plná podpora bank a grantů
<?php elseif ($esg >= 60): ?>🟡 Dobré – standardní podmínky
<?php else: ?>🔴 Slabé – omezený přístup k financím
<?php endif; ?>

TOK PENĚZ MEZI FÁZEMI:

Petr Zeman (FO)
       │
       ▼
Prodej 9 bytů + RD → 38 000 000 Kč
       │
       ▼
Vklad zakladatele do NFO (daňově neutrální)
       │
       ├───▶ Fáze 1: nákup 9 bytů (hotovost)
       ├───▶ Fáze 2: nákup RD (hotovost)
       └───▶ Fáze 3: úvěr na 10 bytů/BD (LTV)
               │
               ▼
           Nájem → cash flow → Fáze 4: reinvestice, škálování, diverzifikace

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

💡 FÁZE 4 – KLÍČOVÉ AKTIVITY:
- Každých 5 let: přeceňování → vyšší LTV → nové úvěry
- Reinvestice cash flowu do komerčních prostor (diverzifikace)
- Zelená rekonstrukce → vyšší ESG skóre → nižší náklady
- Vytváření trvalého kapitálového základu NFO
    </pre>
</form>
</body>
</html>