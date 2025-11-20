<?php
$config = include __DIR__ . '/../config/db.php';

try {
    $pdo = new PDO("mysql:host={$config['host']};dbname={$config['dbname']};charset=utf8mb4", 
                   $config['username'], $config['password']);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Připojeno k DB!";
} catch (PDOException $e) {
    echo "❌ Chyba: " . $e->getMessage();
}