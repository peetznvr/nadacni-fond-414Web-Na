<?php
// Spustíme session (pro anonymní identifikaci návštěvníka)
session_start();

// Pokud návštěvník ještě nemá ID, vytvoříme mu ho
if (!isset($_SESSION['visitor_id'])) {
    $_SESSION['visitor_id'] = uniqid();
}

// Získáme údaje o návštěvě
$visitor_id = $_SESSION['visitor_id'];
$page = $_SERVER['REQUEST_URI'];
$ip = $_SERVER['REMOTE_ADDR'];
$date = date('Y-m-d H:i:s');

// Uložíme data do souboru 'visits.log'
$log_entry = "$date | $visitor_id | $ip | $page\n";
file_put_contents('visits.log', $log_entry, FILE_APPEND | LOCK_EX);
?>
