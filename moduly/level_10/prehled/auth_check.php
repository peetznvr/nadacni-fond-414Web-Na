<?php
function redirect($path) {
    header('Location: ' . $path);
    exit;
}

if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    session_destroy();
    redirect('/login/');
}

// Místo použití $_SESSION['stav'] použijeme level
if (!isset($_SESSION['level']) || $_SESSION['level'] < 10) {
    redirect('/profil/');
}

$config_path = $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';
if (!file_exists($config_path)) {
    error_log('CRIT: Chybí config.php');
    session_destroy();
    redirect('/login/');
}
require $config_path;

if (!isset($pdo) || !$pdo instanceof PDO) {
    error_log('CRIT: Chybí platné DB připojení');
    session_destroy();
    redirect('/login/');
}

try {
    if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
        throw new Exception('Neplatné user_id');
    }

    $stmt = $pdo->prepare("SELECT id, level FROM uzivatele WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        throw new Exception('Uživatel neexistuje');
    }

    $_SESSION['level'] = (int)$user['level'];

    if ($_SESSION['level'] < 10) {
        throw new Exception('Nedostatečná oprávnění');
    }
} catch (Exception $e) {
    error_log('AUTH ERROR: ' . $e->getMessage());
    session_destroy();
    redirect('/login/');
}