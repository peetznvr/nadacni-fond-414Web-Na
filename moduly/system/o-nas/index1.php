<?php
// Načteme stejnou konfiguraci jako v adminu
$config = include $_SERVER['DOCUMENT_ROOT'] . '/../config/db.php';

$aktuality = [];
if ($config && isset($config['host'])) {
    try {
        $pdo = new PDO("mysql:host={$config['host']};dbname={$config['dbname']};charset=utf8mb4", $config['username'], $config['password']);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $stmt = $pdo->query("SELECT titulek, datum FROM news ORDER BY datum DESC LIMIT 10");
        $aktuality = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // Chybu nezobrazuj – jen nech seznam prázdný
        $aktuality = [];
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
  <meta http-equiv="content-type" content="text/html; charset=utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>O nás — Nadační fond 414</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body {
      margin: 0;
      padding: 0;
      font-family: 'Inter', sans-serif;
      background-color: #fff;
      color: #4A5B6B;
      line-height: 1.7;
    }
    #header {
      padding: 15px 20px;
      border-bottom: 1px solid #eee;
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: #fff;
    }
    #header-logo {
      height: 36px;
    }
    .content {
      max-width: 900px;
      margin: 40px auto;
      padding: 0 20px;
    }
    h1, h2, h3 {
      color: #2c3e50;
      margin-top: 2em;
    }
    h1 { font-size: 2.2rem; margin-top: 0; }
    h2 { font-size: 1.6rem; }
    strong {
      font-weight: 600;
      color: #2c3e50;
    }
    footer {
      text-align: center;
      padding: 30px;
      color: #4A5B6B;
      border-top: 1px solid #eee;
      margin-top: 40px;
    }
    a { color: #e74c3c; text-decoration: none; }
    a:hover { text-decoration: underline; }
    ul { padding-left: 20px; }
    .date { color: #7f8c8d; font-weight: 500; }
  </style>
</head>
<body>

  <div id="header">
    <a href="/">
      <img src="/logo.png" alt="Logo Nadačního fondu 414" id="header-logo">
    </a>
  </div>

  <div class="content">

    <h1>O nás</h1>
    <p>Jsme nadační fond, který vznikl, aby zlepšoval postavení <strong>potřebných osob</strong>, zejména <strong>dospělých s postižením, seniorů a jejich rodin</strong>. Všechny naše činnosti jsou podřízeny širšímu cíli, kterým je <strong>pomoc lidem, kteří čelí výzvám spojeným s postižením v rodině a potřebou dlouhodobé péče</strong>, stejně jako zakladatel, který z vozíku pečuje o svou sestru a maminku. Chceme s vámi sdílet tuto pomoc a zkušenosti prostřednictvím vytváření <strong>sociálního a komunitního bydlení</strong>, které slouží jako první <strong>model centra vzájemné pomoci pro širší okruh rodin a zájemců</strong>.</p>
    <p><strong>Nepožadujeme ani nenabízíme daňová zvýhodnění</strong>, přesto jsme věrni myšlence pomoci lidem se zdravotním a mentálním postižením, jejich rodinám, pečujícím a seniorům – všem, kteří potřebují podporu, aby mohli žít <strong>důstojný, naplněný a šťastný život</strong>.</p>

    <h2>V co věříme</h2>
    <p>Věříme v <strong>humanitu</strong>, <strong>solidaritu</strong> a <strong>dlouhodobé uvažování</strong>. Tyto hodnoty jsou základem všeho, co děláme, a odrážejí se v každém našem rozhodnutí. U všech našich činností usilujeme o maximální <strong>transparentnost</strong>, <strong>spravedlnost</strong> a <strong>etiku</strong>, protože <strong>důvěra</strong> je pro nás to nejdůležitější.</p>
    <p>Zastáváme <strong>komunitní a holistický přístup</strong>. Nechceme jen poskytovat podporu, ale budovat <strong>silné vztahy</strong>. Jsme přesvědčeni, že ačkoli náš fond nepoužívá titul veřejné prospěšnosti, nebrání nám to v tom, abychom skutečnou veřejnou prospěšnost provozovali na vlastní náklady.</p>
    <p>Proto dárci, kteří nás podporují, to nedělají kvůli daňovému odpočtu, ale proto, že skutečně věří v naši <strong>vizi</strong> a v to, co děláme. Mít kolem sebe ty, kteří chtějí skutečně pomáhat, je kvalita, která je pro nás tou největší odměnou.</p>
    <p>Zaměřujeme se na to, co je podle nás skutečně důležité a kde můžeme pomoci nejvíce. Chceme být cestou k <strong>dosažitelné péči pro všechny</strong>, kdo ji potřebují.</p>

    <h2>Filantropie</h2>
    <p>Naše filantropické snahy vycházejí z přesvědčení, že každý člověk má právo na důstojný život – bez ohledu na jeho schopnosti, věk nebo sociální postavení. Pracujeme na tom, abychom položili základy pro trvale udržitelný nástroj pomoci – systém, který bude růst, rozvíjet se a sloužit generacím.</p>

    <h2>Aktuality</h2>
    <?php if (!empty($aktuality)): ?>
      <ul>
        <?php foreach ($aktuality as $novinka): ?>
          <li>
            <span class="date"><?= date('j. n. Y', strtotime($novinka['datum'])) ?>:</span>
            <?= htmlspecialchars($novinka['titulek']) ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p>Zatím nejsou k dispozici žádné aktuality.</p>
    <?php endif; ?>

    <h2>Podpořte nás</h2>
    <p>Můžete nám pomoci několika způsoby:</p>
    <ul>
      <li><strong>Radou nebo zkušenostmi:</strong> Vítáme spolupráci na jakémkoli z našich projektů.</li>
      <li><strong>Dobrovolnictvím:</strong> Pomoc při organizaci, komunikaci nebo v projektech.</li>
      <li><strong>Máte nějaké nápady, připomínky?</strong> Neváhejte se na nás obrátit, inspirace a motivace je vřele vítána.</li>
      <li><strong>Napište nám:</strong> (odkud jste, co děláte, sdílejte s námi váš příběh)</li>
    </ul>

    <h2>Kontakt</h2>
    <p>
      <strong>Nadační fond 414</strong><br>
      IČO: 23522224<br>
      Vančurova 414, 543 01 Vrchlabí<br>
      <a href="mailto:info@nf414.cz">info@nf414.cz</a><br>
      <a href="https://www.nf414.cz">www.nf414.cz</a>
    </p>

    <div style="margin-top: 40px; font-size: 0.9em; color: #7f8c8d; text-align: center;">
      <a href="kodex.htm">Etický kodex</a> | <a href="gdpr.htm">GDPR</a> | <a href="cookies.htm">Cookies</a><br>
      Copyright © 2025 Nadační fond 414 | Všechna práva vyhrazena
    </div>

  </div>

  <footer>
    © 2025 Nadační fond 414 — Všechna práva vyhrazena.
  </footer>

</body>
</html>