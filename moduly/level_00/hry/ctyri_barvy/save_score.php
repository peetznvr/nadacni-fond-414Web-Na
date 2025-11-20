<?php
session_start();

// Kontrola přihlášení
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    http_response_code(403);
    exit('Přístup odepřen.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metoda není povolena.');
}

require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

$player_id = $_SESSION['user_id'] ?? null;
$email = $_SESSION['email'] ?? '';
$level = (int)($_POST['level'] ?? 1);
$repeat = (int)($_POST['repeat'] ?? 0);
$completed = (bool)($_POST['completed'] ?? false);

if (!$player_id || empty($email)) {
    exit("Chybí údaje uživatele.");
}

// Získej přezdívku z emailu (část před @)
$nickname = explode('@', $email)[0];
$nickname = substr($nickname, 0, 50);

// Odhad správných tahů
$total_correct = 0;
for ($l = 1; $l < $level; $l++) {
    $total_correct += $l * 10;
}
$total_correct += $repeat * $level;
$errors = $completed ? 0 : 1;

// Najdi nebo vlož hráče
$stmt = $pdo->prepare("SELECT * FROM players WHERE player_id = ?");
$stmt->execute([$player_id]);
$player = $stmt->fetch();

if (!$player) {
    // Nový hráč
    $success_rate = $completed ? 100.00 : ($total_correct > 0 ? ($total_correct / ($total_correct + $errors)) * 100 : 0);
    $pdo->prepare("
        INSERT INTO players (player_id, nickname, max_level, success_rate, total_errors)
        VALUES (?, ?, ?, ?, ?)
    ")->execute([$player_id, $nickname, $level, round($success_rate, 2), $errors]);
} else {
    // Aktualizace
    $new_max_level = max((int)$player['max_level'], $level);
    $new_total_correct = $total_correct;
    $new_total_errors = (int)$player['total_errors'] + $errors;
    $new_total_moves = $new_total_correct + $new_total_errors;
    $new_success_rate = $new_total_moves > 0 ? ($new_total_correct / $new_total_moves) * 100 : 0;

    $pdo->prepare("
        UPDATE players 
        SET nickname = ?, 
            max_level = ?, 
            success_rate = ?, 
            total_errors = ?,
            last_played = NOW()
        WHERE player_id = ?
    ")->execute([
        $nickname,
        $new_max_level,
        round($new_success_rate, 2),
        $new_total_errors,
        $player_id
    ]);
}
?>