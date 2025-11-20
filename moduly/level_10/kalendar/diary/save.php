<?php
header('Content-Type: text/plain; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

$date = $_POST['date'] ?? '';
$text = $_POST['text'] ?? '';

// Validace data (formát: YYYY-MM-DD)
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) exit;

// Ochrana proti XSS – uložíme čistý text
$text = trim(strip_tags($text));
if ($text === '') exit;

// Formát řádku: datum|text
$line = $date . '|' . $text . PHP_EOL;

// Uložení do souboru
file_put_contents('diar.txt', $line, FILE_APPEND | LOCK_EX);
?>