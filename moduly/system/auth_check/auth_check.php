<?php
// auth_check.php – vlož do každé chráněné stránky nahoře

session_start();

// 1. Není přihlášen?
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    header('Location: /moduly/system/prihlaseni/?error=Nejste přihlášen.');
    exit;
}

// 2. Účet není schválen?
if (!isset($_SESSION['stav']) || $_SESSION['stav'] !== 'schvaleny') {
    header('Location: /moduly/system/cekani.php');
    exit;
}

// 3. Kontrola minimální úrovně – předána jako parametr
function require_level($min_level) {
    if (!isset($_SESSION['level']) || $_SESSION['level'] < $min_level) {
        http_response_code(403);
        die('🔐 Přístup odepřen. Potřebujete úroveň ' . $min_level . ' nebo vyšší.');
    }
}