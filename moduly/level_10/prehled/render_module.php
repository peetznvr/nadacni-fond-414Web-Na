<?php
$show_debug = ($_SESSION['level'] >= 10 && isset($_GET['debug']));

echo '<style>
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
    font-family: \'Inter\', sans-serif;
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
</style>';

echo '<h1 class="module-title-inline">';
echo '<span class="module-icon">👥</span>';
echo '<span class="module-title-text">' . htmlspecialchars('Přehled pro správce', ENT_QUOTES, 'UTF-8') . '</span>';
echo '</h1>';

if ($show_debug) {
    echo '<div style="background:#2d2d2d; color:#fff; padding:10px; margin:10px 0; font-family:monospace; font-size:12px;">';
    echo '<strong>DEBUG: Reálná data z DB</strong><br>';
    echo 'Počet členů: ' . $pocet_clenu . '<br>';
    echo 'Aktivní projekty: ' . $aktivni_projekty . '<br>';
    echo 'Motiv: tmavý (vynucen)<br>';
    echo '</div>';
}

echo '<h2>' . htmlspecialchars('Rychlý přehled', ENT_QUOTES, 'UTF-8') . '</h2>';
echo '<ul>';
echo '<li><strong>' . htmlspecialchars('Počet členů:', ENT_QUOTES, 'UTF-8') . '</strong> ' . htmlspecialchars($pocet_clenu, ENT_QUOTES, 'UTF-8') . '</li>';
echo '<li><strong>' . htmlspecialchars('Aktivní projekty:', ENT_QUOTES, 'UTF-8') . '</strong> ' . htmlspecialchars($aktivni_projekty, ENT_QUOTES, 'UTF-8') . '</li>';
echo '</ul>';

echo '<h2>' . htmlspecialchars('Statistiky podle úrovní', ENT_QUOTES, 'UTF-8') . '</h2>';
echo '<ul>';
foreach ($statistiky_urovni as $stat) {
    echo '<li><strong>' . htmlspecialchars($stat['nazev'], ENT_QUOTES, 'UTF-8') . ':</strong> ' . htmlspecialchars($stat['pocet'], ENT_QUOTES, 'UTF-8') . '</li>';
}
echo '</ul>';

echo '<h2>' . htmlspecialchars('Poslední schválení uživatelé', ENT_QUOTES, 'UTF-8') . '</h2>';
echo '<ul>';
foreach ($posledni_uzivatele as $uziv) {
    echo '<li>' . htmlspecialchars($uziv['jmeno'], ENT_QUOTES, 'UTF-8') . ' (' . htmlspecialchars($uziv['level'], ENT_QUOTES, 'UTF-8') . ') – ' . htmlspecialchars(date('j.n.Y', strtotime($uziv['date'])), ENT_QUOTES, 'UTF-8') . '</li>';
}
echo '</ul>';

echo '<footer><p>&copy; 2025 Nadační fond 414 | Všechna práva vyhrazena</p></footer>';