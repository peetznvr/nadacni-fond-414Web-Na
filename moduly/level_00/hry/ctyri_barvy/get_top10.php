<?php
header('Content-Type: application/json');
require 'db.php';

$stmt = $pdo->query("
    SELECT nickname, max_level, success_rate 
    FROM players 
    ORDER BY max_level DESC, success_rate DESC, last_played DESC 
    LIMIT 10
");

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
?>