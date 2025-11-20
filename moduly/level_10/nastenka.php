<?php
session_start();

if (!isset($_SESSION['level']) || $_SESSION['level'] != 10) {
    die("<h2>⛔ Přístup odepřen</h2><p>Potřebujete úroveň 10 pro zobrazení této stránky.</p>");
}

$config = include __DIR__ . '/../config/db.php';

try {
    $pdo = new PDO("mysql:host={$config['host']};dbname={$config['dbname']};charset=utf8mb4",
                   $config['username'], $config['password']);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->query("SELECT jmeno, foto_path FROM uzivatele WHERE foto_path IS NOT NULL AND foto_path != '' ORDER BY id");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<!DOCTYPE html>
<html lang='cs'>
<head>
    <meta charset='UTF-8'>
    <title>Nástěnka - Uživatelé</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f9f9f9; padding: 20px; }
        h1 { text-align: center; margin-bottom: 30px; }
        .grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; }
        .user { text-align: center; }
        .user img { width: 150px; height: 150px; object-fit: cover; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); }
        .user h3 { margin: 10px 0 5px; font-size: 1.1em; color: #333; }
    </style>
</head>
<body>
    <h1>👥 Nástěnka uživatelů</h1>
    <div class='grid'>";

    foreach ($users as $user) {
        $name = htmlspecialchars($user['jmeno'], ENT_QUOTES, 'UTF-8');
        $photo = htmlspecialchars($user['foto_path'], ENT_QUOTES, 'UTF-8');
        echo "
        <div class='user'>
            <img src='$photo' alt='$name'>
            <h3>$name</h3>
        </div>";
    }

    echo "
    </div>
</body>
</html>";

} catch (PDOException $e) {
    echo "<p style='color:red; text-align:center;'>❌ Chyba DB: " . htmlspecialchars($e->getMessage()) . "</p>";
}