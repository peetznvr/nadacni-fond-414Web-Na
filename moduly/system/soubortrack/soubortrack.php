<?php
// /moduly/system/soubortrack.php
// Sledování návštěv pomocí čistého PDO – bez Nette

// Spustíme session, pokud ještě neběží
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cesta ke konfiguraci (mimo www)
$configPath = __DIR__ . '/../../../config/db.php';
if (!file_exists($configPath)) {
    error_log('Sledování: chybí ' . $configPath);
    return;
}

require $configPath;

if (!isset($databaseConfig) || !is_array($databaseConfig)) {
    error_log('Sledování: chybí $databaseConfig v db.php');
    return;
}

try {
    $pdo = new PDO(
        $databaseConfig['dsn'],
        $databaseConfig['user'],
        $databaseConfig['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
        ]
    );

    // Unikátní ID návštěvníka
    if (!isset($_SESSION['visitor_id'])) {
        $_SESSION['visitor_id'] = 'nf_' . bin2hex(random_bytes(16)); // bezpečnější než uniqid()
    }

    $stmt = $pdo->prepare("
        INSERT INTO visits (visit_time, visitor_id, ip_address, visited_page)
        VALUES (NOW(), ?, ?, ?)
    ");

    $stmt->execute([
        $_SESSION['visitor_id'],
        $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
        $_SERVER['REQUEST_URI'] ?? '/'
    ]);

} catch (PDOException $e) {
    error_log('Sledování selhalo: ' . $e->getMessage());
}