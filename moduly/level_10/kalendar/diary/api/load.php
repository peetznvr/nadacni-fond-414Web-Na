<?php
header('Content-Type: text/plain; charset=utf-8');

$date = $_GET['date'] ?? '';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    exit;
}

$notes = [];
if (file_exists('diar.txt')) {
    $lines = file('diar.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '|') === false) continue;
        [$d, $t] = explode('|', $line, 2);
        if ($d === $date) {
            $notes[] = $t;
        }
    }
}
echo implode("\n", $notes);
?>