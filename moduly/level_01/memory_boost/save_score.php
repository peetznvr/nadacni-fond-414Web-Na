<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Metoda není povolena']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$name = trim($input['name'] ?? '');
$score = (int)($input['score'] ?? 0);

if (!$name || $score <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Neplatná data']);
    exit;
}

$scoresFile = 'scores.json';
$scores = [];

if (file_exists($scoresFile)) {
    $json = file_get_contents($scoresFile);
    $scores = json_decode($json, true) ?: [];
}

// Přidat nový výsledek
$scores[] = ['name' => $name, 'score' => $score];

// Seřadit sestupně podle skóre
usort($scores, function($a, $b) {
    return $b['score'] <=> $a['score'];
});

// Omezit na TOP 10
$scores = array_slice($scores, 0, 10);

// Uložit zpět
file_put_contents($scoresFile, json_encode($scores, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

echo json_encode([
    'status' => 'success',
    'leaderboard' => $scores
]);
?>