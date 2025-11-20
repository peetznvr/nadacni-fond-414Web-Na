<?php
// Inicializace session (musí být na začátku skriptu)
session_start();

// Načtení Composer autoloaderu (nutné pro Tracy)
require __DIR__ . '/vendor/autoload.php';

// Konfigurace Tracy Debuggeru
$allowedIp = '46.255.15.10'; // Povolená IP adresa pro development mód
$remoteIp = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'; // Aktuální IP adresa návštěvníka
$logDir = __DIR__ . '/log'; // Adresář pro logy

// Vytvoření adresáře pro logy, pokud neexistuje
if (!is_dir($logDir)) mkdir($logDir, 0777, true);

// Nastavení Tracy Debuggeru podle IP adresy
if ($remoteIp === $allowedIp) {
    \Tracy\Debugger::enable(\Tracy\Debugger::DEVELOPMENT, $logDir); // Development mód (detailní logy)
} else {
    \Tracy\Debugger::enable(\Tracy\Debugger::PRODUCTION, $logDir); // Production mód (minimalní logy)
}

// Načtení tracking souboru (pokud existuje)
$trackFile = __DIR__ . '/moduly/system/soubortrack.php';
if (file_exists($trackFile)) include $trackFile;

// Načtení hlavičky (header)
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/header_.php';

// Načtení úvodní sekce
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/uvod_.php';

// Načtení sekce "O nás"
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/onas_.php';

// Načtení sekce "Věříme"
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/verime_.php';

// Načtení sekce "Transparentnost"
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/transparentnost_.php';

// Načtení sekce "Kariéra"
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/kariera_.php';

// Načtení sekce "Kontakt"
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/kontakt_.php';

// Načtení sekce "Tým"
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/tym_.php';

// Načtení patičky (footer)
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/footer_.php';

// Načtení skriptů (JavaScript atd.)
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/scripts_.php';
?>