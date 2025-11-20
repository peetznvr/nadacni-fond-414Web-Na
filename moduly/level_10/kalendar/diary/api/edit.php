<?php
header('Content-Type: text/plain; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

$index = $_POST['index'] ?? '';
$originalDate = $_POST['originalDate'] ?? '';
$newDate = $_POST['newDate'] ?? '';
$newTime = $_POST['newTime'] ?? '';
$newText = $_POST['newText'] ?? '';

if (!is_numeric($index) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $originalDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $newDate)) {
    exit('Chyba: Neplatné parametry');
}

// Ochrana proti XSS
$newText = trim(strip_tags($newText));
if ($newText === '') exit('Chyba: Text nemůže být prázdný');

// Pokud je zadán čas, přidáme ho na začátek textu
if (!empty($newTime)) {
    $newText = $newTime . ' ' . $newText;
}

// Načteme všechny záznamy
$lines = file_exists('diar.txt') ? file('diar.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];

// Najdeme řádek podle indexu a původního data
$found = false;
for ($i = 0; $i < count($lines); $i++) {
    if (strpos($lines[$i], '|') === false) continue;
    [$d, $t] = explode('|', $lines[$i], 2);
    if ($d === $originalDate && $i == $index) {
        $lines[$i] = $newDate . '|' . $newText;
        $found = true;
        break;
    }
}

if (!$found) exit('Chyba: Záznam nenalezen');

// Uložíme zpět
file_put_contents('diar.txt', implode(PHP_EOL, $lines) . PHP_EOL, LOCK_EX);

echo "OK";
?>