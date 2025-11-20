<?php
session_start();

// 1. Ověř přihlášení
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    header('Location: /moduly/system/prihlaseni/?error=Nejste přihlášen.');
    exit;
}

// 2. Ověř schválení účtu
if (!isset($_SESSION['stav']) || $_SESSION['stav'] !== 'schvaleny') {
    header('Location: /moduly/system/cekani/');
    exit;
}

// 3. Načti uživatele a úroveň
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

$stmt = $pdo->prepare("SELECT * FROM uzivatele WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$current_user = $stmt->fetch();

if (!$current_user) {
    session_destroy();
    header('Location: /moduly/system/prihlaseni/?error=Profil nebyl nalezen.');
    exit;
}

// Načteme název úrovně
$stmt_level = $pdo->prepare("SELECT nazev FROM levely_nazvy WHERE level = ?");
$stmt_level->execute([$current_user['level']]);
$level_name = $stmt_level->fetchColumn() ?? 'Neznámý level';