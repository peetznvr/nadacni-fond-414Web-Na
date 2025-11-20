<?php
$view = $_GET['view'] ?? 'month';
$date = $_GET['date'] ?? date('Y-m-d');

// Validace
if (!in_array($view, ['day', 'week', 'month'])) exit('Neplatný pohled');

$params = ['date' => $date];
if ($view === 'month') {
    $m = $_GET['m'] ?? date('n');
    $y = $_GET['y'] ?? date('Y');
    $params['m'] = (int)$m;
    $params['y'] = (int)$y;
}

// Předání parametrů do view
foreach ($params as $k => $v) {
    $_GET[$k] = $v;
}

// Načtení view
$viewFile = __DIR__ . "/../views/{$view}.php";
if (file_exists($viewFile)) {
    include $viewFile;
} else {
    echo "Pohled nenalezen.";
}
?>