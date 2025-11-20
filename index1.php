<?php
session_start();
require __DIR__ . '/vendor/autoload.php';

$allowedIp = '46.255.15.10';
$remoteIp = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$logDir = __DIR__ . '/log';
if (!is_dir($logDir)) mkdir($logDir, 0777, true);

if ($remoteIp === $allowedIp) {
    \Tracy\Debugger::enable(\Tracy\Debugger::DEVELOPMENT, $logDir);
} else {
    \Tracy\Debugger::enable(\Tracy\Debugger::PRODUCTION, $logDir);
}

$trackFile = __DIR__ . '/moduly/system/soubortrack.php';
if (file_exists($trackFile)) include $trackFile;
?>
<!DOCTYPE html>
<html lang="cs">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nadační fond 414</title>

  <!-- Google Analytics -->
  <script async src="https://www.googletagmanager.com/gtag/js?id=G-0Y540HBY5B"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', 'G-0Y540HBY5B');
  </script>

  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/css.css">
</head>
<body>

<header id="header">
  <a href="/" aria-label="Domů">
    <img src="/logo.png" alt="Logo Nadačního fondu 414" id="header-logo">
  </a>
  <button id="menuBtn" aria-label="Otevřít menu" onclick="toggleMenu()">☰</button>
  <div style="position: absolute; right: 20px; top: 50%; transform: translateY(-50%); text-align: right;">
    <div>Nadační fond 414</div>
    <div style="font-size: 0.85em; opacity: 0.8;">filantroo</div>
  </div>
</header>

<nav id="sidebar">
  <a href="/" onclick="closeMenu()">Úvodní stránka</a>
  <a href="/moduly/system/o-nas/" onclick="closeMenu()">O nás</a>
  <a href="/moduly/system/kontakty/" onclick="closeMenu()">Kontakt</a>
  <a href="/moduly/system/prihlaseni/" onclick="closeMenu()">Přihlášení</a>
</nav>

<div id="overlay" onclick="closeMenu()"></div>

<main class="main-content">
  <h1 class="main-title">Nadační fond 414</h1>
  <p>Vítejte na našem webu.</p>
</main>

<footer>© 2025 Nadační fond 414 — Všechna práva vyhrazena.</footer>

<script>
function toggleMenu() {
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('overlay');
  sidebar.classList.toggle('open');
  overlay.style.display = sidebar.classList.contains('open') ? 'block' : 'none';
}

function closeMenu() {
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('overlay');
  sidebar.classList.remove('open');
  overlay.style.display = 'none';
}
</script>

</body>
</html>