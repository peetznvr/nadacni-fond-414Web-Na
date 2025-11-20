<?php
session_start();
if (!isset($_SESSION['level']) || $_SESSION['level'] < 10) {
    die("<h2 style='color:#ff6b6b;'>⛔ Přístup odepřen – vyžadována úroveň 10</h2>");
}

$outputFile = $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/o-nas/index.php';

$sections = [
    'about' => "Jsme nadační fond, který vznikl, aby zlepšoval postavení **potřebných osob**, zejména **dospělých s postižením, seniorů a jejich rodin**. Všechny naše činnosti jsou podřízeny širšímu cíli, kterým je **pomoc lidem, kteří čelí výzvám spojeným s postižením v rodině a potřebou dlouhodobé péče**, stejně jako zakladatel, který z vozíku pečuje o svou sestru a maminku. Chceme s vámi sdílet tuto pomoc a zkušenosti prostřednictvím vytváření **sociálního a komunitního bydlení**, které slouží jako první **model centra vzájemné pomoci pro širší okruh rodin a zájemců**.\n\n**Nepožadujeme ani nenabízíme daňová zvýhodnění**, přesto jsme věrni myšlence pomoci lidem se zdravotním a mentálním postižením, jejich rodinám, pečujícím a seniorům – všem, kteří potřebují podporu, aby mohli žít **důstojný, naplněný a šťastný život**.",
    'believe' => "Věříme v **humanitu**, **solidaritu** a **dlouhodobé uvažování**. Tyto hodnoty jsou základem všeho, co děláme, a odrážejí se v každém našem rozhodnutí. U všech našich činností usilujeme o maximální **transparentnost**, **spravedlnost** a **etiku**, protože **důvěra** je pro nás to nejdůležitější.\n\nZastáváme **komunitní a holistický přístup**. Nechceme jen poskytovat podporu, ale budovat **silné vztahy**. Jsme přesvědčeni, že ačkoli náš fond nepoužívá titul veřejné prospěšnosti, nebrání nám to v tom, abychom skutečnou veřejnou prospěšnost provozovali na vlastní náklady.\n\nProto dárci, kteří nás podporují, to nedělají kvůli daňovému odpočtu, ale proto, že skutečně věří v naši **vizi** a v to, co děláme. Mít kolem sebe ty, kteří chtějí skutečně pomáhat, je kvalita, která je pro nás tou největší odměnou.\n\nZaměřujeme se na to, co je podle nás skutečně důležité a kde můžeme pomoci nejvíce. Chceme být cestou k **dosažitelné péči pro všechny**, kdo ji potřebují.",
    'philanthropy' => "Naše filantropické snahy vycházejí z přesvědčení, že každý člověk má právo na důstojný život – bez ohledu na jeho schopnosti, věk nebo sociální postavení. Pracujeme na tom, abychom položili základy pro trvale udržitelný nástroj pomoci – systém, který bude růst, rozvíjet se a sloužit generacím.\n\nProto podporujeme:",
    'goals' => "Naším hlavním cílem je položit základy pro **trvale udržitelný a efektivní systém pomoci**. Nechceme pomáhat jen krátkodobě, ale zajistit **dlouhodobý růst fondu**, a tím i podporu a plnohodnotný život pro ty, kteří to potřebují.\n\nKonkrétně se zaměřujeme na:",
    'support' => "Můžete nám pomoci několika způsoby:",
    'contact' => "**Nadační fond 414**\ničo: 23522224\nVančurova 414\n543 01 Vrchlabí\ninfo@nf414.cz\nwww.nf414.cz"
];

if (file_exists($outputFile)) {
    $content = file_get_contents($outputFile);
    foreach ($sections as $key => $default) {
        if (preg_match('/<!--SECTION:' . preg_quote($key, '/') . '-->(.*?)<!--END_SECTION-->/s', $content, $match)) {
            $sections[$key] = trim($match[1]);
        }
    }
}

$message = '';

if ($_POST && ($_POST['action'] ?? '') === 'save') {
    $newSections = [];
    foreach (array_keys($sections) as $key) {
        $newSections[$key] = trim($_POST['content'][$key] ?? '');
    }

    // Pomocná funkce pro bezpečné escapování do PHP řetězce
    function escapePhpString($str) {
        return str_replace(['\\', '"', "\n", "\r"], ['\\\\', '\\"', '\\n', '\\r'], $str);
    }

    // Generování PHP souboru – bez heredoc, jen řetězce
    $phpContent = '<?php' . "\n";
    foreach ($newSections as $key => $text) {
        $phpContent .= '$' . $key . ' = "' . escapePhpString($text) . '";' . "\n";
    }
    $phpContent .= '?>' . "\n";

    $htmlTemplate = '
<!DOCTYPE html>
<html lang="cs">
<head>
  <meta http-equiv="content-type" content="text/html; charset=utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>O nás — Nadační fond 414</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body { margin:0; padding:0; font-family:\'Inter\',sans-serif; background:#fff; color:#4A5B6B; line-height:1.7; }
    #header { padding:15px 20px; border-bottom:1px solid #eee; display:flex; justify-content:space-between; align-items:center; background:#fff; }
    #header-logo { height:36px; }
    .content { max-width:900px; margin:40px auto; padding:0 20px; }
    h1,h2,h3 { color:#2c3e50; margin-top:2em; }
    h1 { font-size:2.2rem; margin-top:0; }
    h2 { font-size:1.6rem; }
    strong { font-weight:600; color:#2c3e50; }
    footer { text-align:center; padding:30px; color:#4A5B6B; border-top:1px solid #eee; margin-top:40px; }
    a { color:#e74c3c; text-decoration:none; }
    a:hover { text-decoration:underline; }
    ul { padding-left:20px; }
  </style>
</head>
<body>

  <div id="header">
    <a href="/index.php"><img src="/logo.png" alt="Logo Nadačního fondu 414" id="header-logo"></a>
  </div>

  <div class="content">

    <h1>O nás</h1>
    <?= render($about) ?>

    <h2>V co věříme</h2>
    <?= render($believe) ?>

    <h2>Filantropie</h2>
    <?= render($philanthropy) ?>

    <h2>Naše cíle</h2>
    <?= render($goals) ?>

    <h2>Aktuality</h2>
    <?php
    try {
        $config = include $_SERVER[\'DOCUMENT_ROOT\'] . \'/../config/db.php\';
        $pdo = new PDO("mysql:host={$config[\'host\']};dbname={$config[\'dbname\']};charset=utf8mb4", $config[\'username\'], $config[\'password\']);
        $stmt = $pdo->query("SELECT titulek, datum FROM news ORDER BY datum DESC LIMIT 10");
        $aktuality = $stmt->fetchAll();
        if ($aktuality): ?>
          <ul>
            <?php foreach ($aktuality as $a): ?>
              <li><span style="color:#7f8c8d;"><?= date(\'j. n. Y\', strtotime($a[\'datum\'])) ?>:</span> <?= htmlspecialchars($a[\'titulek\']) ?></li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p>Zatím nejsou k dispozici žádné aktuality.</p>
        <?php endif;
    } catch (Exception $e) { echo "<p>Zatím nejsou k dispozici žádné aktuality.</p>"; }
    ?>

    <h2>Podpořte nás</h2>
    <?= render($support) ?>

    <h2>Kontakt</h2>
    <?= render($contact) ?>

    <div style="margin-top:40px;font-size:0.9em;color:#7f8c8d;text-align:center;">
      <a href="/kodex.htm">Etický kodex</a> | <a href="/gdpr.htm">GDPR</a> | <a href="/cookies.htm">Cookies</a><br>
      Copyright © 2025 Nadační fond 414 | Všechna práva vyhrazena
    </div>

  </div>

  <footer>© 2025 Nadační fond 414 — Všechna práva vyhrazena.</footer>

</body>
</html>';

    // Definice funkce render() přímo ve výstupním souboru
    $renderFunc = '
<?php
function render($text) {
    $text = htmlspecialchars($text, ENT_NOQUOTES, \'UTF-8\');
    $text = preg_replace(\'/\\*\\*(.*?)\\*\\*/\', \'<strong>$1</strong>\', $text);
    $text = preg_replace(\'/^- (.*?)(\\n|$)/m\', \'<li>$1</li>\', $text);
    if (strpos($text, \'<li>\') !== false) {
        $text = preg_replace(\'/(<li>.*<\\/li>)/s\', \'<ul>$1</ul>\', $text);
    }
    return nl2br($text);
}
?>';

    // Sestavení finálního souboru
    $finalOutput = $renderFunc . "\n" . $phpContent . "\n" . $htmlTemplate;

    if (file_put_contents($outputFile, $finalOutput)) {
        $message = "<p style='color:#4ade80;'>✅ Stránka byla úspěšně uložena.</p>";
    } else {
        $message = "<p style='color:#f87171;'>❌ Nelze zapsat soubor. Zkontrolujte oprávnění složky.</p>";
    }
}

function renderPreview($text) {
    $text = htmlspecialchars($text, ENT_NOQUOTES, 'UTF-8');
    $text = preg_replace('/\*\*(.*?)\*\*/', '<strong>$1</strong>', $text);
    $text = preg_replace('/^- (.*?)(\n|$)/m', '<li>$1</li>', $text);
    if (strpos($text, '<li>') !== false) {
        $text = preg_replace('/(<li>.*<\/li>)/s', '<ul>$1</ul>', $text);
    }
    return nl2br($text);
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
  <meta charset="UTF-8">
  <title>Editor „O nás“ — Admin</title>
  <style>
    :root {
      --bg: #121212;
      --card: #1e1e1e;
      --text: #e0e0e0;
      --border: #333;
      --input-bg: #2a2a2a;
      --btn-save: #4ade80;
    }
    body {
      background: var(--bg);
      color: var(--text);
      font-family: system-ui, sans-serif;
      padding: 20px;
    }
    .container { max-width: 900px; margin: 0 auto; }
    h1 { color: var(--btn-save); margin-bottom: 20px; }
    .section {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 8px;
      padding: 20px;
      margin-bottom: 20px;
    }
    textarea {
      width: 100%;
      min-height: 150px;
      padding: 12px;
      background: var(--input-bg);
      border: 1px solid var(--border);
      border-radius: 6px;
      color: var(--text);
      font-family: monospace;
      resize: vertical;
    }
    button {
      padding: 12px 24px;
      background: var(--btn-save);
      color: #000;
      border: none;
      border-radius: 6px;
      font-weight: bold;
      cursor: pointer;
      font-size: 1.1em;
    }
    .message {
      background: var(--card);
      padding: 12px;
      border-radius: 6px;
      margin-bottom: 20px;
      border: 1px solid var(--border);
    }
    a { color: #60a5fa; text-decoration: none; }
  </style>
</head>
<body>
  <div class="container">
    <h1>📝 Editor stránky „O nás“</h1>
    <?php if ($message) echo '<div class="message">' . $message . '</div>'; ?>

    <form method="POST">
      <input type="hidden" name="action" value="save">

      <div class="section">
        <h2>O nás</h2>
        <textarea name="content[about]"><?= htmlspecialchars($sections['about']) ?></textarea>
      </div>

      <div class="section">
        <h2>V co věříme</h2>
        <textarea name="content[believe]"><?= htmlspecialchars($sections['believe']) ?></textarea>
      </div>

      <div class="section">
        <h2>Filantropie</h2>
        <textarea name="content[philanthropy]"><?= htmlspecialchars($sections['philanthropy']) ?></textarea>
      </div>

      <div class="section">
        <h2>Naše cíle</h2>
        <textarea name="content[goals]"><?= htmlspecialchars($sections['goals']) ?></textarea>
      </div>

      <div class="section">
        <h2>Podpořte nás</h2>
        <textarea name="content[support]"><?= htmlspecialchars($sections['support']) ?></textarea>
      </div>

      <div class="section">
        <h2>Kontakt</h2>
        <textarea name="content[contact]"><?= htmlspecialchars($sections['contact']) ?></textarea>
      </div>

      <button type="submit">💾 Uložit a aktualizovat stránku</button>
    </form>

    <br><a href="/moduly/system/o-nas/">← Zobrazit veřejnou stránku</a>
  </div>
</body>
</html>