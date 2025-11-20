<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';
$name = trim($input['name'] ?? '');

if (!$name) {
    echo json_encode(['error' => 'Jméno chybí']);
    exit;
}

$playersFile = 'players.json';
$scoresFile = 'scores.json';

// Vytvoření souborů, pokud neexistují
if (!file_exists($playersFile)) file_put_contents($playersFile, json_encode([]));
if (!file_exists($scoresFile)) file_put_contents($scoresFile, json_encode([]));

$players = json_decode(file_get_contents($playersFile), true) ?: [];
$scores = json_decode(file_get_contents($scoresFile), true) ?: [];

if ($action === 'load') {
    if (isset($players[$name])) {
        echo json_encode([
            'exists' => true,
            'level' => (int)$players[$name]['level'],
            'gamesInLevel' => (int)$players[$name]['gamesInLevel'],
            'totalGames' => (int)$players[$name]['totalGames'],
            'totalScore' => (int)$players[$name]['totalScore']
        ]);
    } else {
        echo json_encode(['exists' => false]);
    }
    exit;
}

if ($action === 'save_player') {
    $players[$name] = [
        'level' => (int)($input['level'] ?? 1),
        'gamesInLevel' => (int)($input['gamesInLevel'] ?? 0),
        'totalGames' => (int)($input['totalGames'] ?? 0),
        'totalScore' => (int)($input['totalScore'] ?? 0)
    ];
    file_put_contents($playersFile, json_encode($players, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    echo json_encode(['status' => 'saved']);
    exit;
}

if ($action === 'save_score') {
    $score = (int)($input['score'] ?? 0);
    if ($score > 0) {
        $scores[] = ['name' => $name, 'score' => $score];
        usort($scores, function($a, $b) {
            return $b['score'] <=> $a['score'];
        });
        $scores = array_slice($scores, 0, 10);
        file_put_contents($scoresFile, json_encode($scores, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        echo json_encode(['leaderboard' => $scores]);
    }
    exit;
}
?>