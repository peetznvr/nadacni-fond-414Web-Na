<?php
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    die(json_encode(['ok' => false, 'error' => 'Žádná data']));
}

// Povolená pole
$allowed = [
    'jmeno', 'prijmeni', 'firma', 'email', 'telefon', 'www', 'adresa_mesto',
    'adresa_ulice', 'adresa_psc', 'adresa_stat', 'typ', 'vztah_k_nf',
    'dulezity', 'zobraz_jmeno', 'nick', 'pohlavi', 'datum_narozeni',
    'oblast', 'cas', 'misto', 'heslo', 'level', 'stav', 'schvalen',
    'foto_path', 'zobraz_fotku', 'oblast_pusobeni', 'role', 'dovednosti',
    'dovednosti_list', 'chce_financne_pomahat', 'celkem_darovano',
    'posledni_dar', 'datum_posledniho_daru', 'motivace', 'gdpr_souhlas',
    'pribehy', 'poznamka', 'posledni_kontakt', 'level_popis',
    'datum_vztahu', 'datum_vytvoreni', 'reset_token', 'reset_token_expires'
];

// Filtrujeme a připravíme data
$insert_data = [];
foreach ($allowed as $col) {
    $insert_data[$col] = $data[$col] ?? null;
}

// Checkboxy
$bools = ['dulezity', 'zobraz_jmeno', 'schvalen', 'zobraz_fotku', 'chce_financne_pomahat'];
foreach ($bools as $b) {
    $insert_data[$b] = !empty($data[$b]) && strtolower($data[$b]) !== 'ne' ? 1 : 0;
}

// Čísla
$insert_data['level'] = (int)($insert_data['level'] ?? 1);
$insert_data['celkem_darovano'] = str_replace(' ', '', str_replace(',', '.', $insert_data['celkem_darovano'] ?? 0));
$insert_data['posledni_dar'] = str_replace(' ', '', str_replace(',', '.', $insert_data['posledni_dar'] ?? 0));

// Systémová pole
$insert_data['created_at'] = date('Y-m-d H:i:s');
$insert_data['datum_registrace'] = date('Y-m-d H:i:s');
$insert_data['stav'] = $insert_data['stav'] ?? 'aktivni';
$insert_data['typ'] = $insert_data['typ'] ?? 'osoba';

try {
    $cols = array_keys($insert_data);
    $placeholders = str_repeat('?,', count($cols) - 1) . '?';
    $sql = "INSERT INTO uzivatele (" . implode(', ', $cols) . ") VALUES ($placeholders)";
    $pdo->prepare($sql)->execute(array_values($insert_data));
    echo json_encode(['ok' => true]);
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}