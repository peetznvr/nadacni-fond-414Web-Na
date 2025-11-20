<?php
/*
Postav investiční model kalkulaci s nulovým vkladem a opakovatelnými cykly pomocí checkbox. Cyklus 1: pořízením úvěru ze stavebního spoření, které nepožaduje zástavu z pořizované nemovitosti, tato nemovitost poslouží jako zástava k dalším úvěrům, přidej výpočet, cena bytu, zástavy, děleno(roletka) 1, 2, 3 – 20 = výše úvěru přl LTV.

Model započítá zvýhodněními pro neziskovou organizaci (NFO), která je zřízena pro poskytování bydlení sociálně znevýhodněným.

📌 STÁVAJÍCÍ PORTFOLIO:
- Vlastník: Petr Zeman
- Počet bytů: 9 (všechny splacené, bez hypoték, bez zástav)
- Obsazeno: 8 bytů → nájem 12 000 Kč/měsíc/byn
- Roční cash flow z portfolia: cca 115 200 Kč (8 × 12 000 × 12)
- Tržní hodnota: 3 500 000 Kč/byn → celkem 31 500 000 Kč

🎯 CÍL: Převést majetek do NFO. Uvažuj dvě varianty:

VARIANTA 1 – Vklad zakladatele (daňově výhodný):
- Petr Zeman převede byty do NFO jako **vklad zakladatele**.
- Tento převod **není předmětem daně z příjmů ani DPH** (§ 15 zák. 586/1992 Sb.).
- NFO získává majetek zdarma → žádný nákupní náklad.
- Byty **nelze použít jako zástavu** pro nové úvěry (jsou v majetku NFO, banky často neberou NFO jako spolehlivého dlužníka).
- Cash flow z nájmů zůstává v NFO → lze použít na provoz nebo částečné umoření hypoték nových bytů.
- Nevýhoda: žádné zvýšení LTV kapacity.

VARIANTA 2 – Prodej + použití jako zástava:
- Petr Zeman **prodá byty NFO** za tržní cenu (31,5 M Kč).
- NFO si na nákup vezme **úvěr** (např. 90 % LTV = 28,35 M Kč), zbytek doplní z vlastních zdrojů (nebo z vkladu zakladatele).
- Poté může NFO **použít tyto byty jako zástavu** pro další úvěry na nákup nových bytů (LTV až 90 %).
- Výhoda: **expanze portfolia rychlejší**, vyšší pákový efekt.
- Nevýhoda: 
  - Prodej může být **daňově zatížen** (pokud Petr Zeman není OSVČ nebo nemá výjimku),
  - NFO nese **dluhové zatížení** → nižší cash flow kvůli splátkám.

🔍 POŽADAVEK:
- Přidej **přepínač (radio button)** pro výběr:  
  ○ Varianta 1 – Vklad zakladatele (bez zástavy, bez daně)  
  ○ Varianta 2 – Prodej + zástava (s úvěrem, s možnou daní)
- Pokud je vybrána Varianta 2:
  - Přidej parametr: **Daň z prodeje (%)** (default 0 % – předpokládáme výjimku pro dlouhodobé držení)
  - NFO si bere úvěr na nákup stávajících bytů → tento úvěr se **přičítá ke splátkám**
  - Tyto byty se **považují za zástavu** → umožňují vyšší LTV u nových úvěrů (v modelu: LTV nových bytů = 90 % i bez dělení)
- Pokud je vybrána Varianta 1:
  - Žádné splátky za stávající byty
  - Nelze použít dělení (roletku) – LTV nových bytů se počítá standardně
- V obou případech se stávající byty **započítávají do hodnoty portfolia a výnosů**

📊 VÝSTUP:
- Přehled vývoje portfolia na 20 let:
  Rok | cash flow | nájemné | splátky | inflace | výnosy | hodnota portfolia
- Navíc: **shrnutí výhodnosti** – která varianta dává vyšší kumulativní cash flow a rychlejší růst?

⚙️ TECHNICKÉ POŽADAVKY:
- Interaktivní PHP simulátor
- Automatické přepočítání při jakékoli změně (bez tlačítka „Přepočítat“)
- Žádné HTML tabulky – pouze textový výstup v <pre>
- Dark theme, monospace font (Fira Code/Consolas), line-height ≤ 1.1
- CSS externě v `css.css`
- Písmo 12–14px, kompaktní řádky, bez mezer – jako ve VS Code
*/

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
    'stavajici_pouzit' => 'on',
    'stavajici_byty' => 9,
    'stavajici_obsazeno' => 8,
    'varianta' => '1', // '1' = vklad zakladatele, '2' = prodej + zástava
    'dan_prodej' => 0.0, // %
];

$params = array_merge($default, $_POST ?: []);

$stavajici_pouzit = isset($params['stavajici_pouzit']) && $params['stavajici_pouzit'] === 'on';
$varianta = $params['varianta'] ?? '1';
$dan_prodej = $params['dan_prodej'] / 100;

$ltv_factor = $params['ltv'] / 100;
$inflace = $params['inflace'] / 100;
$urok = $params['urok'] / 100;
$pocet_novych_bytu = (int)$params['pocet_cyklu'];

$stavajici_byty = (int)$params['stavajici_byty'];
$stavajici_obsazeno = min($stavajici_byty, (int)$params['stavajici_obsazeno']);

// === Úvěr na nové byty ===
$uvver_na_byt = $params['cena_bytu'] * $ltv_factor;
// Varianta 2: LTV plná → ignorujeme roletku
$uvver_upraveny = ($varianta === '2') ? $uvver_na_byt : ($uvver_na_byt / max(1, min(20, $params['roletka'])));

$m = $params['splatnost'] * 12;
$i = $urok / 12;
if ($i == 0) {
    $splátka_měsíčně_nove = $uvver_upraveny / $m;
} else {
    $splátka_měsíčně_nove = $uvver_upraveny * ($i * pow(1 + $i, $m)) / (pow(1 + $i, $m) - 1);
}
$splátka_ročně_nove = $splátka_měsíčně_nove * 12;

// === Stávající portfolio ===
$splátka_ročně_stavajici = 0;
$uvěr_na_stavajici = 0;
if ($stavajici_pouzit && $varianta === '2') {
    $hodnota_stavajici_celkem = $stavajici_byty * $params['cena_bytu'];
    $uvěr_na_stavajici = $hodnota_stavajici_celkem * $ltv_factor * (1 - $dan_prodej);
    // Splátka na stávající byty (stejné podmínky)
    if ($i == 0) {
        $splátka_měsíčně_stav = $uvěr_na_stavajici / $m;
    } else {
        $splátka_měsíčně_stav = $uvěr_na_stavajici * ($i * pow(1 + $i, $m)) / (pow(1 + $i, $m) - 1);
    }
    $splátka_ročně_stavajici = $splátka_měsíčně_stav;
}

$najem_ročně_na_byt = $params['najem'] * 12;

// === Výpočet na 20 let ===
$data = [];
$kumul_cashflow = 0;
for ($rok = 0; $rok <= 20; $rok++) {
    $cena_bytu_rok = $params['cena_bytu'] * pow(1 + $inflace, $rok);

    // Stávající
    if ($stavajici_pouzit) {
        $hodnota_stavajici = $stavajici_byty * $cena_bytu_rok;
        $najem_stavajici = ($rok == 0) ? 0 : $stavajici_obsazeno * $najem_ročně_na_byt * pow(1 + $inflace, $rok - 1);
    } else {
        $hodnota_stavajici = 0;
        $najem_stavajici = 0;
    }

    // Nové
    $hodnota_novych = $pocet_novych_bytu * $cena_bytu_rok;
    $hodnota_portfolia = $hodnota_stavajici + $hodnota_novych;

    if ($rok == 0) {
        $najem_novych = 0;
        $celkove_splatky = 0;
        $vynosy = 0;
        $cashflow = -$uvver_upraveny * $pocet_novych_bytu;
        if ($varianta === '2' && $stavajici_pouzit) {
            $cashflow -= $uvěr_na_stavajici; // počáteční výdej na nákup stávajících
        }
    } else {
        $najem_novych = $pocet_novych_bytu * $najem_ročně_na_byt * pow(1 + $inflace, $rok - 1);
        $splatky_nove = $splátka_ročně_nove * $pocet_novych_bytu;
        $splatky_stavajici = $stavajici_pouzit && $varianta === '2' ? $splátka_ročně_stavajici : 0;
        $celkove_splatky = $splatky_nove + $splatky_stavajici;
        $vynosy = $najem_stavajici + $najem_novych;
        $cashflow = $vynosy - $celkove_splatky;
    }

    $kumul_cashflow += $cashflow;

    $data[$rok] = [
        'cashflow' => $cashflow,
        'najem' => $najem_novych,
        'splatky' => $celkove_splatky,
        'inflace_kumul' => pow(1 + $inflace, $rok) - 1,
        'vynosy' => $vynosy,
        'hodnota_portfolia' => $hodnota_portfolia,
    ];
}

// === Shrnutí varianty ===
if ($stavajici_pouzit) {
    $shrnuti_varianta = ($varianta === '1')
        ? "VARIANTA 1: Vklad zakladatele (bez daně, bez splátek, bez zástavy)"
        : "VARIANTA 2: Prodej + zástava (úvěr na stávající, LTV plná)";
} else {
    $shrnuti_varianta = "Stávající portfolio: NEZAPOČTENO";
}

$shrnuti_stavajici = $stavajici_pouzit 
    ? "Stávající portfolio: {$stavajici_byty} bytů ({$stavajici_obsazeno} obsazených)"
    : "Stávající portfolio: NEZAPOČTENO";
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Investiční model – NFO + strategie převodu</title>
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
    Počet nových cyklů: <input type="number" name="pocet_cyklu" value="<?= $params['pocet_cyklu'] ?>" min="0" max="20"><br>
    m² bytu: <input type="number" name="m2" value="<?= $params['m2'] ?>" readonly> (info)<br>
    Děleno (roletka 1–20): <select name="roletka"><?php
        for ($i = 1; $i <= 20; $i++) {
            echo "<option value='$i'" . ($params['roletka'] == $i ? ' selected' : '') . ">$i</option>";
        }
    ?></select><br><br>

    <label>
        <input type="checkbox" name="stavajici_pouzit" <?= $stavajici_pouzit ? 'checked' : '' ?>> Započíst stávající portfolio (9 bytů, 8 obsazených)
    </label><br><br>

    <?php if ($stavajici_pouzit): ?>
    Strategie převodu do NFO:<br>
    <label><input type="radio" name="varianta" value="1" <?= $varianta === '1' ? 'checked' : '' ?>> Varianta 1 – Vklad zakladatele (bez daně, bez zástavy)</label><br>
    <label><input type="radio" name="varianta" value="2" <?= $varianta === '2' ? 'checked' : '' ?>> Varianta 2 – Prodej + zástava (s úvěrem, LTV plná)</label><br>
    <?php if ($varianta === '2'): ?>
    Daň z prodeje (%): <input type="number" name="dan_prodej" value="<?= $params['dan_prodej'] ?>" step="0.1" min="0" max="30"> (0 % = daňová výjimka)<br>
    <?php endif; ?>
    <br>
    <?php endif; ?>

    <pre class="output">
<?= $shrnuti_stavajici ?>
<?= $shrnuti_varianta ?>

PŘEHLED VÝVOJE PORTFOLIA (<?= $params['pocet_cyklu'] ?> nových bytů<?= $stavajici_pouzit ? ' + stávajících' : '' ?>)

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

<?php if ($stavajici_pouzit && $varianta === '1'): ?>
💡 Varianta 1: Vyšší cash flow (žádné splátky za stávající), ale nižší expanzní kapacita.
<?php elseif ($stavajici_pouzit && $varianta === '2'): ?>
💡 Varianta 2: Nižší cash flow kvůli splátkám, ale vyšší LTV → rychlejší růst portfolia.
<?php endif; ?>
    </pre>
</form>
</body>
</html>