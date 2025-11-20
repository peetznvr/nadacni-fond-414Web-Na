<?php
session_start();

// --- Tracy Debugger ---
$root = $_SERVER['DOCUMENT_ROOT'];
if (file_exists($root . '/vendor/autoload.php')) {
    require $root . '/vendor/autoload.php';

    $allowedIp = '46.255.15.10';
    $remoteIp = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $logDir = $root . '/log';
    if (!is_dir($logDir)) @mkdir($logDir, 0777, true);

    if ($remoteIp === $allowedIp) {
        \Tracy\Debugger::enable(\Tracy\Debugger::DEVELOPMENT, $logDir);
    } else {
        \Tracy\Debugger::enable(\Tracy\Debugger::PRODUCTION, $logDir);
    }
}

// --- Načtení aktuálních novinek ---
$aktuality = [];
$configPath = $root . '/config/db.php';
if (file_exists($configPath)) {
    $config = include $configPath;
    if ($config && isset($config['host'])) {
        try {
            $pdo = new PDO("mysql:host={$config['host']};dbname={$config['dbname']};charset=utf8mb4", $config['username'], $config['password']);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $stmt = $pdo->query("SELECT titulek, datum FROM news ORDER BY datum DESC LIMIT 10");
            $aktuality = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $aktuality = [];
        }
    }
}

// --- Sledování návštěv ---
$trackFile = $root . '/moduly/system/soubortrack/soubortrack.php';
if (file_exists($trackFile)) {
    include $trackFile;
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>O nás — Nadační fond 414</title>

  <!-- Google Analytics -->
  <script async src="https://www.googletagmanager.com/gtag/js?id=G-0Y540HBY5B"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', 'G-0Y540HBY5B');
  </script>

  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
      font-family: 'Inter', sans-serif;
      background: #fff;
      color: #333;
      line-height: 1.6;
    }
    #header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 1rem;
      background: #f8f9fa;
      border-bottom: 1px solid #eee;
    }
    #header-logo { height: 40px; }
    #menuBtn {
      background: none;
      border: none;
      font-size: 1.5rem;
      cursor: pointer;
    }

    .main-content {
      padding: 2rem;
    }

    #sidebar {
      position: fixed;
      top: 0;
      left: -250px;
      width: 250px;
      height: 100vh;
      background: #2c3e50;
      color: white;
      padding-top: 60px;
      transition: left 0.3s;
      z-index: 1000;
    }
    #sidebar.active {
      left: 0;
    }
    #sidebar a {
      display: block;
      padding: 1rem 2rem;
      color: white;
      text-decoration: none;
      border-bottom: 1px solid #34495e;
    }
    #sidebar a:hover {
      background: #34495e;
    }

    #overlay {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100vw;
      height: 100vh;
      background: rgba(0,0,0,0.5);
      z-index: 999;
    }
    #overlay.active {
      display: block;
    }

    footer {
      text-align: center;
      padding: 1.5rem;
      margin-top: 2rem;
      border-top: 1px solid #eee;
      color: #777;
    }

    @media (max-width: 768px) {
      .main-content { padding: 1rem; }
    }
  </style>
</head>
<body>

<div id="header">
  <a href="/"><img src="/logo.png" alt="Logo Nadačního fondu 414" id="header-logo"></a>
  <button id="menuBtn" onclick="toggleMenu()">☰</button>
</div>

<div class="main-content">
  <h1 class="main-title">O nás</h1>

  <p>Jsem Petr ZEMAN, jsem zakladatel a člen správní rady Nadačního fondu 414. Pocházím z Vrchlabí, je mi přes padesát, třicet let jsem na vozíku, jsem kvadruplegik, jsem nesoběstačný – <strong>potřebuji nepřetržitý dohled 24 hodin denně</strong>. Celý život jsem pracoval jako fyzická osoba, podnikal jako OSVČ, maloval jsem, psal, a jako s.r.o. jsem založil a provozoval chráněnou dílnu, zaměstnával zdravotně postižené, pomáhal jim stavět se zpět na nohy, provozoval jsem internetový obchod, vyráběl dřevěné hračky, zabýval se grafikou, reklamními technologiemi, zdravou výživou, až mě po deseti letech mé zdravotní problémy donutily všechno opustit.</p>

  <p>Pak onemocněla moje maminka – bohužel, <strong>jediná osoba, která se o mě a o moji sestru Šárku starala</strong>. Šárka je moje starší sestra – DMO (dětská mozková obrna), hluchoněmá, ochrnutá, nesvéprávná a také na vozíku. Mamince je dnes 76, a když ji zastihly zdravotní problémy, tak jsme se ze dne na den ocitli <strong>úplně bez pomoci</strong>, a já se musel začít o nás tři poprvé v životě nějak starat sám. Tedy o mě a o sestru doma a o maminku na dálku v nemocnici, abych si brzy uvědomil, že <strong>na jednoho chlápka na vozíku je to víc, než sám uveze</strong>. A proto vznikl Nadační fond 414 – jako forma pomoci, <strong>někdo, kdo se postará o sestru a o maminku, kdybych já nemohl</strong>.</p>

  <p>Vše tedy začalo z nutnosti řešit vlastní problém. A také proto, že <strong>nechci, aby vše, co jsem v životě vybudoval, zmizelo se mnou</strong>. Chci, aby to, co po mně zbude, pomáhalo dál.</p>

  <p><strong>Věřím, že každý má právo na důstojný život</strong> – bez ohledu na to, jak moc se pohybuje, mluví nebo pamatuje. Věřím, že péče, čas strávený péčí, pomocí nebo jen snahou pomoci, službou někomu, něčemu, nemusí být ztrátou času, zoufalstvím. <strong>Naopak! Může být posláním, smyslem života. Společným dílem. Něčím, co nás přesahuje. Skutečnou hodnotou.</strong></p>

  <p>Mým cílem je <strong>vybudovat trvale udržitelný model 24/7 péče</strong>, který umožní lidem s postižením, jejich rodinám i seniorům <strong>žít plnohodnotný život v komunitě, nikoli v izolaci</strong>.</p>

  <p>Chci položit základy pro dlouhodobě udržitelnou pomoc v podobě Nadačního fondu 414, a spolu s tím přišel na svět i nápad na <strong>bytový komunitní dům, ve kterém budou žít potřební spolu s těmi, kdo jim pomáhají</strong>, podle jejich pravidel.</p>

  <p><strong>Proč to dělám? Jsem jeden z těch, kdo sám pomoc potřebuje. Protože si myslím, že i my zasloužíme žít normálně.</strong></p>

  <p>Proto nyní vkládám veškerou svou energii, čas i prostředky do jediné věci, která má smysl, kterou je Nadační fond 414, protože <strong>mi to dává smysl</strong>. Nepožaduji od nikoho nic. Naopak – nabízím tento příběh, model a podanou ruku k něčemu většímu, co dává smysl. <strong>Mít kolem sebe lidi s otevřeným srdcem je pro mě ta největší odměna.</strong></p>

  <p>Budu rád, když pomůžeš – ať už radou, zkušeností, dobrou vůlí nebo prostě tím, že mi povíš svůj příběh.</p>

  <p>Pokud to máš stejně a chceš vědět víc, projdi registrací a třeba jen sleduj aktuality, co se u nás děje. Už se tak trošku známe – napiš mi, rád tě poznám!</p>

  <h2>Aktuality</h2>
  <?php if (!empty($aktuality)): ?>
    <ul>
      <?php foreach ($aktuality as $novinka): ?>
        <li>
          <span style="font-weight:bold;color:#7f8c8d;"><?= date('j. n. Y', strtotime($novinka['datum'])) ?>:</span>
          <?= htmlspecialchars($novinka['titulek'], ENT_QUOTES, 'UTF-8') ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <p>Zatím nejsou k dispozici žádné aktuality.</p>
  <?php endif; ?>

  <h2>Podpořte nás</h2>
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
</div>

<div id="sidebar">
  <a href="/">Úvodní stránka</a>
  <a href="/moduly/system/o-nas/">O nás</a>
  <a href="/moduly/system/kontakty/">Kontakt</a>
  <a href="/moduly/system/prihlaseni/">Přihlášení</a>
</div>
<div id="overlay" onclick="closeMenu()"></div>

<footer>© 2025 Nadační fond 414 — Všechna práva vyhrazena.</footer>

<script>
  function toggleMenu() {
    document.getElementById('sidebar').classList.toggle('active');
    document.getElementById('overlay').classList.toggle('active');
  }
  function closeMenu() {
    document.getElementById('sidebar').classList.remove('active');
    document.getElementById('overlay').classList.remove('active');
  }
</script>
</body>
</html>