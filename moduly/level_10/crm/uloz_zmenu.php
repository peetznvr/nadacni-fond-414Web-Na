<?php
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$id = (int)($data['id'] ?? 0);
$col = trim($data['col'] ?? '');
$value = $data['value'] ?? '';

if (!$id || !$col) {
    echo json_encode(['ok' => false, 'error' => 'Chybí ID nebo sloupec']);
    exit;
}

$povolene = ['jmeno', 'prijmeni', 'firma', 'email', 'telefon', 'poznamka', 'zdroj', 'dulezity', 'typ', 'level', 'stav'];
if (!in_array($col, $povolene)) {
    echo json_encode(['ok' => false, 'error' => 'Sloupec není upravitelný']);
    exit;
}

if ($col === 'dulezity') {
    $value = in_array(strtolower(trim($value)), ['ano', '1', 'true', 'yes']) ? 1 : 0;
} elseif ($col === 'level') {
    $value = (int)$value;
    if ($value < 0 || $value > 11) {
        echo json_encode(['ok' => false, 'error' => 'Level musí být 0–11']);
        exit;
    }
} elseif ($col === 'stav') {
    if (!in_array($value, ['aktivni', 'neaktivni', 'pozastaveno', 'archiv'])) {
        echo json_encode(['ok' => false, 'error' => 'Neplatný stav']);
        exit;
    }
} else {
    $value = trim($value);
}

try {
    $pdo->prepare("UPDATE uzivatele SET `$col` = ? WHERE id = ?")->execute([$value, $id]);
    echo json_encode(['ok' => true]);
} catch (PDOException $e) {
    echo json_encode(['ok' => false, 'error' => 'Chyba uložení']);
}