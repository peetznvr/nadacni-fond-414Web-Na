<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Nulová varianta – NF 414</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="css.css">
    
    </head>
<body>

<?php
$defaults = [
    'byt_cena' => 3500000,
    'najem_start' => 12000,
    'inflace' => 7,
    'urok' => 6,
    'ltv' => 90,
    'pocet_cyklu' => 10,
    'nklady_pece_rok' => 1271070,
    'pece_aktivni' => 1, // NOVÁ VOLITELNÁ PROMĚNNÁ
    'prujem_sarka' => 27000,
    'prujem_petr' => 27000,
    'duchod_petr' => 15000,
    'duchod_sarka' => 15000,
    'duchod_liduska' => 12000,
    'bezmocnost_castka' => 10000,
    'bezmocnost_aktivni' => 0,
    'dan_z_najmu' => 15,
    'odpisy_aktivni' => 1,
    'odpis_let' => 30,
    'rezerva_mesice' => 6,
    'dluhopisy_aktivni' => 0,
    'dluhopisy_castka' => 1000000,
    'dluhopisy_urok' => 4.5,
    'show_info' => 0
];

$params = $defaults;
foreach ($defaults as $key => $value) {
    if (isset($_POST[$key])) {
        if (in_array($key, ['bezmocnost_aktivni', 'odpisy_aktivni', 'dluhopisy_aktivni', 'show_info', 'pece_aktivni'])) {
            $params[$key] = 1;
        } else {
            $params[$key] = is_numeric($_POST[$key]) ? floatval($_POST[$key]) : $value;
        }
    } else {
        if (in_array($key, ['bezmocnost_aktivni', 'odpisy_aktivni', 'dluhopisy_aktivni', 'pece_aktivni']) && !isset($_POST[$key])) {
            $params[$key] = 0;
        }
    }
}

if (!isset($_POST['pece_aktivni'])) {
    $params['pece_aktivni'] = 0;
}


function vypocet_splatky($castka, $urok_rocne, $splatnost_let) {
    $mesicni_urok = $urok_rocne / 100 / 12;
    $mesice = $splatnost_let * 12;
    if ($mesicni_urok == 0) return $castka / $mesice;
    return $castka * ($mesicni_urok * pow(1 + $mesicni_urok, $mesice)) / (pow(1 + $mesicni_urok, $mesice) - 1);
}

$pocet_bytu = 5 * $params['pocet_cyklu'];
$celkem_nemovitosti = $pocet_bytu + $params['pocet_cyklu'];
$hodnota_portfolia_rok1 = $celkem_nemovitosti * $params['byt_cena'];
$ltv_pocatecni = $params['ltv'] / 100;
$dluh_rok1 = $pocet_bytu * $params['byt_cena'] * $ltv_pocatecni;
$celkova_splatka = vypocet_splatky($dluh_rok1, $params['urok'], 30);

// Náklady na péči pro výpočet daně
$naklady_pro_dan = $params['pece_aktivni'] ? $params['nklady_pece_rok'] : 0; 

$odpis_rocne = $params['odpisy_aktivni'] ? ($params['byt_cena'] / $params['odpis_let']) * $pocet_bytu : 0;
$najem_rok1 = $pocet_bytu * $params['najem_start'] * 12;

// Výpočet daně s volitelnými náklady na péči
$zaklad_dane_rok1 = max(0, $najem_rok1 - $odpis_rocne - $naklady_pro_dan);
$dan_rok1 = $zaklad_dane_rok1 * ($params['dan_z_najmu'] / 100);
$najem_cisty_rok1 = $najem_rok1 - $dan_rok1;
$cashflow_najem_rok1 = $najem_cisty_rok1 - ($celkova_splatka * 12);

$mesicni_najem_celkem = $pocet_bytu * $params['najem_start'];
$rezerva_potrebna = $mesicni_najem_celkem * $params['rezerva_mesice'];

$bezmocnost = $params['bezmocnost_aktivni'] ? $params['bezmocnost_castka'] : 0;
$dluhopisy_prijem = $params['dluhopisy_aktivni'] ? $params['dluhopisy_castka'] * ($params['dluhopisy_urok'] / 100) : 0;

$prujmy_rok1_mesicne = $params['prujem_sarka'] + $params['prujem_petr'] +
                          $params['duchod_petr'] + $params['duchod_sarka'] + $params['duchod_liduska'] +
                          $bezmocnost + ($dluhopisy_prijem / 12);
$prujmy_rok1_rocne = $prujmy_rok1_mesicne * 12;

$dti_rok1 = $prujmy_rok1_mesicne > 0 ? ($celkova_splatka / $prujmy_rok1_mesicne * 100) : 0;

// Náklady na péči pro rodinné cash flow
$naklady_pece_cashflow = $params['pece_aktivni'] ? $params['nklady_pece_rok'] : 0; 
$cashflow_rodina_rok1 = $prujmy_rok1_rocne - ($celkova_splatka * 12) - $naklady_pece_cashflow - $dan_rok1; 


$inflace = $params['inflace'] / 100;
$hodnota_20 = $hodnota_portfolia_rok1 * pow(1 + $inflace, 19);
$najem_20 = $najem_rok1 * pow(1 + $inflace, 19);
$nklady_20 = $params['nklady_pece_rok'] * pow(1 + $inflace, 19);

// Prognóza 20 let s volitelnými náklady na péči
$naklady_pro_dan_20 = $params['pece_aktivni'] ? $nklady_20 : 0; 
$naklady_pece_cashflow_20 = $params['pece_aktivni'] ? $nklady_20 : 0; 

$odpis_20 = $odpis_rocne * pow(1 + $inflace, 19);
$zaklad_dane_20 = max(0, $najem_20 - $odpis_20 - $naklady_pro_dan_20); 
$dan_20 = $zaklad_dane_20 * ($params['dan_z_najmu'] / 100);
$najem_cisty_20 = $najem_20 - $dan_20;
$cashflow_najem_20 = $najem_cisty_20 - ($celkova_splatka * 12);
$ltv_20 = $dluh_rok1 / $hodnota_20 * 100;
$prujmy_20_mesicne = $prujmy_rok1_mesicne * pow(1 + $inflace, 19);
$dti_20 = $prujmy_20_mesicne > 0 ? ($celkova_splatka / $prujmy_20_mesicne * 100) : 0;
$cashflow_rodina_20 = ($prujmy_20_mesicne * 12) - ($celkova_splatka * 12) - $naklady_pece_cashflow_20 - $dan_20; 


// Scénář: Nízká inflace
$inflace_nizka = 0.02;
$najem_20_nizka = $najem_rok1 * pow(1 + $inflace_nizka, 19);
$nklady_20_nizka = $params['nklady_pece_rok'] * pow(1 + $inflace_nizka, 19);

$naklady_pro_dan_20_nizka = $params['pece_aktivni'] ? $nklady_20_nizka : 0; 

$odpis_20_nizka = $odpis_rocne * pow(1 + $inflace_nizka, 19);
$dan_20_nizka = max(0, $najem_20_nizka - $odpis_20_nizka - $naklady_pro_dan_20_nizka) * ($params['dan_z_najmu'] / 100); 
$cashflow_20_nizka = ($najem_20_nizka - $dan_20_nizka) - ($celkova_splatka * 12);

// Scénář: Vysoké úroky
$spl_vysoky = vypocet_splatky($dluh_rok1, 8, 30);
$cashflow_20_vysoky = $najem_20 - ($spl_vysoky * 12) - $dan_20;

$ltv_rok1 = $dluh_rok1 / $hodnota_portfolia_rok1 * 100;
?>


    <div class="container">
        <h1>Nulová varianta – NF 414</h1>
        <p class="intro"><em>Model: 0 Kč vkladu → 10 cyklů za 1 rok → růst 20 let</em></p>
        <p class="intro">Jak to funguje? Tento nástroj simuluje investiční strategii „nulové varianty“ podle NF 414 včetně daní, odpisů, rezervního fondu, dluhopisů a rodinné bonity. Tato verze je bezpečná pro antivirus – bez dynamického JavaScriptu.</p>
        <hr>

        <form method="POST">
            <h2>Vstupní parametry</h2>

            <h3>Nemovitosti</h3>
            <label>Cena 1 bytu (Kč):</label> <input type="number" name="byt_cena" value="<?= intval($params['byt_cena']) ?>">
            <label>Nájem (Kč/měsíc):</label> <input type="number" name="najem_start" value="<?= $params['najem_start'] ?>">
            <label>Inflace (%):</label> <input type="number" step="0.1" name="inflace" value="<?= $params['inflace'] ?>">
            <label>Úrok hypotéky (%):</label> <input type="number" step="0.1" name="urok" value="<?= $params['urok'] ?>">
            <label>LTV (%):</label> <input type="number" name="ltv" value="<?= $params['ltv'] ?>">
            <label>Počet cyklů:</label> <input type="number" name="pocet_cyklu" value="<?= $params['pocet_cyklu'] ?>">
            <label>Náklady na péči (Kč/rok):</label> <input type="number" name="nklady_pece_rok" value="<?= intval($params['nklady_pece_rok']) ?>">
            <label><input type="checkbox" name="pece_aktivni" <?= $params['pece_aktivni'] ? 'checked' : '' ?>> **Zahrnout náklady na péči**</label>

            <h3>Rodinné příjmy</h3>
            <label>Příjem Šárka (Kč):</label> <input type="number" name="prujem_sarka" value="<?= intval($params['prujem_sarka']) ?>">
            <label>Příjem Petr (Kč):</label> <input type="number" name="prujem_petr" value="<?= intval($params['prujem_petr']) ?>">
            <label>Důchod Petr (Kč):</label> <input type="number" name="duchod_petr" value="<?= intval($params['duchod_petr']) ?>">
            <label>Důchod Šárka (Kč):</label> <input type="number" name="duchod_sarka" value="<?= intval($params['duchod_sarka']) ?>">
            <label>Důchod Liduška (Kč):</label> <input type="number" name="duchod_liduska" value="<?= intval($params['duchod_liduska']) ?>">
            <label><input type="checkbox" name="bezmocnost_aktivni" <?= $params['bezmocnost_aktivni'] ? 'checked' : '' ?>> Příspěvek na bezmocnost</label>
            <input type="number" name="bezmocnost_castka" value="<?= intval($params['bezmocnost_castka']) ?>">

            <h3>Daň a odpisy</h3>
            <label>Daň z nájmu (%):</label>
            <select name="dan_z_najmu">
                <option value="15" <?= $params['dan_z_najmu'] == 15 ? 'selected' : '' ?>>15 %</option>
                <option value="19" <?= $params['dan_z_najmu'] == 19 ? 'selected' : '' ?>>19 %</option>
            </select>
            <label><input type="checkbox" name="odpisy_aktivni" <?= $params['odpisy_aktivni'] ? 'checked' : '' ?>> Zapnout odpisy (1/<?= $params['odpis_let'] ?> ročně)</label>

            <h3>Rezerva a páka</h3>
            <label>Měsíců nájmu v rezervě:</label> <input type="number" name="rezerva_mesice" value="<?= $params['rezerva_mesice'] ?>">
            <label><input type="checkbox" name="dluhopisy_aktivni" <?= $params['dluhopisy_aktivni'] ? 'checked' : '' ?>> Investovat do dluhopisů (externí kapitál)</label>
            <label>Částka (Kč):</label> <input type="number" name="dluhopisy_castka" value="<?= intval($params['dluhopisy_castka']) ?>">
            <label>Úrok dluhopisů (%):</label> <input type="number" step="0.1" name="dluhopisy_urok" value="<?= $params['dluhopisy_urok'] ?>">

            <button type="submit">Přepočítat</button>
        </form>
        <hr>

        <p class="reseni">**Řešení:** Pro úspěšnou realizaci je klíčové snížit LTV a/nebo snížit počet cyklů v prvním roce, dokud nebude dosaženo přijatelného DTI a pozitivního cash flow, nebo použít externí kapitál (dluhopisy), který model simuluje.</p>

        <hr>

        <h2>Výsledky po 1 roce</h2>
        <div class="vysledek">
            <div class="radek"><span class="label">Počet bytů:</span><span class="value number"><?= $pocet_bytu ?></span></div>
            <div class="radek"><span class="label">Hodnota portfolia:</span><span class="value number"><?= number_format($hodnota_portfolia_rok1, 0, ',', ' ') ?> Kč</span></div>
            <div class="radek"><span class="label">LTV:</span><span class="value number"><?= number_format($ltv_rok1, 1) ?> %</span></div>
            <div class="radek"><span class="label">Rezerva (<?= $params['rezerva_mesice'] ?>× nájem):</span><span class="value number"><?= number_format($rezerva_potrebna, 0, ',', ' ') ?> Kč</span></div>
            <div class="radek"><span class="label">Náklady na péči (aktivní):</span><span class="value"><?= $params['pece_aktivni'] ? number_format($params['nklady_pece_rok'], 0, ',', ' ') . ' Kč' : 'Neaktivní' ?></span></div>
            <div class="radek"><span class="label">Daň z nájmu:</span><span class="value number"><?= number_format($dan_rok1, 0, ',', ' ') ?> Kč</span></div>
            <div class="radek"><span class="label">Čistý nájem:</span><span class="value number"><?= number_format($najem_cisty_rok1, 0, ',', ' ') ?> Kč</span></div>
            <div class="radek"><span class="label">**Cash flow (nájem):**</span><span class="value number <?= $cashflow_najem_rok1 >= 0 ? 'positive' : 'negative' ?>">**<?= number_format($cashflow_najem_rok1, 0, ',', ' ') ?> Kč**</span></div>
        </div>

        <h2>Rodinná bonita (s ohledem na náklady na péči)</h2>
        <div class="vysledek prognosis">
            <h3>Po 1 roce</h3>
            <div class="radek"><span class="label">Příjmy měsíčně:</span><span class="value number"><?= number_format($prujmy_rok1_mesicne, 0, ',', ' ') ?> Kč</span></div>
            <div class="radek"><span class="label">DTI:</span><span class="value number <?= $dti_rok1 > 50 ? 'negative' : ($dti_rok1 > 40 ? 'warning' : 'positive') ?>"><?= number_format($dti_rok1, 1) ?> %</span></div>
            <div class="radek"><span class="label">**Rodinný cash flow:**</span><span class="value number <?= $cashflow_rodina_rok1 >= 0 ? 'positive' : 'negative' ?>">**<?= number_format($cashflow_rodina_rok1, 0, ',', ' ') ?> Kč**</span></div>
            <h3>Po 20 letech (při <?= $params['inflace'] ?> % inflace)</h3>
            <div class="radek"><span class="label">Příjmy měsíčně:</span><span class="value number"><?= number_format($prujmy_20_mesicne, 0, ',', ' ') ?> Kč</span></div>
            <div class="radek"><span class="label">DTI:</span><span class="value number <?= $dti_20 > 50 ? 'negative' : ($dti_20 > 40 ? 'warning' : 'positive') ?>"><?= number_format($dti_20, 1) ?> %</span></div>
            <div class="radek"><span class="label">**Rodinný cash flow:**</span><span class="value number <?= $cashflow_rodina_20 >= 0 ? 'positive' : 'negative' ?>">**<?= number_format($cashflow_rodina_20, 0, ',', ' ') ?> Kč**</span></div>
        </div>

        <h2>Prognóza portfolia po 20 letech</h2>
        <div class="vysledek">
            <div class="radek"><span class="label">Hodnota portfolia:</span><span class="value number"><?= number_format($hodnota_20, 0, ',', ' ') ?> Kč</span></div>
            <div class="radek"><span class="label">LTV:</span><span class="value number"><?= number_format($ltv_20, 1) ?> %</span></div>
            <div class="radek"><span class="label">Čistý nájem:</span><span class="value number"><?= number_format($najem_cisty_20, 0, ',', ' ') ?> Kč</span></div>
            <div class="radek"><span class="label">**Cash flow (nájem):**</span><span class="value number <?= $cashflow_najem_20 >= 0 ? 'positive' : 'negative' ?>">**<?= number_format($cashflow_najem_20, 0, ',', ' ') ?> Kč**</span></div>
        </div>
        
        <h2>Scénářová analýza</h2>
        <div class="scenar">
            <div class="radek"><span class="label">Referenční (<?= $params['inflace'] ?> % inflace):</span><span class="value number <?= $cashflow_najem_20 >= 0 ? 'positive' : 'negative' ?>"><?= number_format($cashflow_najem_20, 0, ',', ' ') ?> Kč</span></div>
            <div class="radek"><span class="label">Nízká inflace (2 %):</span><span class="value number <?= $cashflow_20_nizka >= 0 ? 'positive' : 'negative' ?>"><?= number_format($cashflow_20_nizka, 0, ',', ' ') ?> Kč</span></div>
            <div class="radek"><span class="label">Vysoké úroky (8 %):</span><span class="value number <?= $cashflow_20_vysoky >= 0 ? 'positive' : 'negative' ?>"><?= number_format($cashflow_20_vysoky, 0, ',', ' ') ?> Kč</span></div>
        </div>
    </div>
</body>
</html>