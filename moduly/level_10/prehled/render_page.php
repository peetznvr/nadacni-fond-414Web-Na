<?php
$show_debug = ($_SESSION['level'] >= 10 && isset($_GET['debug']));
?>
<!DOCTYPE html>
<html lang="cs" class="theme-dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Přehled pro správce</title>
  <style>
    :root {
      --bg: #121212;
      --card-bg: #1e1e1e;
      --text: #ffffff;
      --text-secondary: #cccccc;
      --accent: #3498db;
      --accent-hover: #2980b9;
      --border: #333333;
      --hover: #2d2d2d;
      --error: #e74c3c;
      --success: #2ecc71;
    }

    body {
      margin: 0;
      padding: 20px;
      font-family: 'Inter', sans-serif;
      background-color: var(--bg);
      color: var(--text);
      line-height: 1.6;
    }

    h1 {
      color: var(--accent);
      text-align: center;
      margin-bottom: 30px;
      font-weight: 600;
      letter-spacing: 0.5px;
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 20px;
      margin-bottom: 40px;
    }

    .stat-card {
      background: var(--card-bg);
      padding: 20px;
      border-radius: 10px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.3);
      text-align: center;
      border: 1px solid var(--border);
      transition: transform 0.2s ease;
    }

    .stat-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0,0,0,0.4);
    }

    .stat-card h3 {
      margin: 0 0 10px;
      font-size: 15px;
      color: var(--text-secondary);
      font-weight: 500;
    }

    .stat-value {
      font-size: 26px;
      font-weight: 700;
      color: var(--accent);
      margin: 0;
      letter-spacing: 0.5px;
    }

    .section {
      background: var(--card-bg);
      padding: 25px;
      border-radius: 10px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.3);
      border: 1px solid var(--border);
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 15px;
      background: var(--bg);
    }

    th, td {
      padding: 12px 15px;
      text-align: left;
      border-bottom: 1px solid var(--border);
      color: var(--text);
    }

    th {
      background: #2d2d2d;
      font-weight: 600;
      color: var(--text);
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    tr:hover {
      background: var(--hover);
    }

    p {
      color: var(--text-secondary);
      margin: 10px 0;
    }

    .empty-message {
      text-align: center;
      padding: 20px;
      color: var(--text-secondary);
      font-style: italic;
    }
  </style>

  <!-- Google Analytics -->
  <script async src="https://www.googletagmanager.com/gtag/js?id=G0Y540HBY5B"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', 'G0Y540HBY5B');
  </script>

  <!-- Tmavý režim je vždy aktivní -->
  <script>
    (function() {
      // Vynutí tmavý režim
      document.documentElement.className = 'theme-dark';
      localStorage.setItem('adminDarkMode', 'true');
    })();
  </script>
</head>
<body>

  <?php if ($show_debug): ?>
    <div style="background:#2d2d2d; color:#fff; padding:10px; margin-bottom:16px; font-family:monospace; font-size:12px;">
      <strong>DEBUG: Reálná data z DB</strong><br>
      Počet členů: <?php echo $pocet_clenu; ?><br>
      Projekty: <?php echo $aktivni_projekty; ?><br>
      Motiv: <span id="theme-indicator">tmavý (vynucen)</span>
    </div>
  <?php endif; ?>

  <main>
    <h1 class="module-title-inline">
      <span class="module-icon">👥</span>
      <span class="module-title-text"><?php echo htmlspecialchars('Přehled pro správce', ENT_QUOTES, 'UTF-8'); ?></span>
    </h1>

    <h2><?php echo htmlspecialchars('Rychlý přehled', ENT_QUOTES, 'UTF-8'); ?></h2>
    <ul>
      <li><strong><?php echo htmlspecialchars('Počet členů:', ENT_QUOTES, 'UTF-8'); ?></strong> <?php echo htmlspecialchars($pocet_clenu, ENT_QUOTES, 'UTF-8'); ?></li>
      <li><strong><?php echo htmlspecialchars('Aktivní projekty:', ENT_QUOTES, 'UTF-8'); ?></strong> <?php echo htmlspecialchars($aktivni_projekty, ENT_QUOTES, 'UTF-8'); ?></li>
    </ul>

    <h2><?php echo htmlspecialchars('Statistiky podle úrovní', ENT_QUOTES, 'UTF-8'); ?></h2>
    <ul>
      <?php foreach ($statistiky_urovni as $stat): ?>
        <li><strong><?php echo htmlspecialchars($stat['nazev'], ENT_QUOTES, 'UTF-8'); ?>:</strong> <?php echo htmlspecialchars($stat['pocet'], ENT_QUOTES, 'UTF-8'); ?></li>
      <?php endforeach; ?>
    </ul>

    <h2><?php echo htmlspecialchars('Poslední schválení uživatelé', ENT_QUOTES, 'UTF-8'); ?></h2>
    <ul>
      <?php foreach ($posledni_uzivatele as $uziv): ?>
        <li><?php echo htmlspecialchars($uziv['jmeno'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($uziv['level'], ENT_QUOTES, 'UTF-8'); ?>) – <?php echo htmlspecialchars(date('j.n.Y', strtotime($uziv['date'])), ENT_QUOTES, 'UTF-8'); ?></li>
      <?php endforeach; ?>
    </ul>

    <footer>
      <p>&copy; 2025 Nadační fond 414 | Všechna práva vyhrazena</p>
    </footer>
  </main>
</body>
</html>