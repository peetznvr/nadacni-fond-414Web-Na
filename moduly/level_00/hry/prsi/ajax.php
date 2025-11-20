<?php
session_start();
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$kod = $input['kod'] ?? null;
$hrac_id = $_SESSION['hrac_id'] ?? null;

// === TEST: Zobrazíme co přišlo a co je v session ===
if (isset($_GET['debug'])) {
    echo "<pre>";
    echo "=== INPUT ===\n";
    print_r($input);
    echo "\n=== SESSION ===\n";
    print_r($_SESSION);
    echo "\n=== HRAC_ID ===\n";
    var_dump($hrac_id);
    echo "</pre>";
    exit;
}

if (!$kod || !$hrac_id) {
    http_response_code(400);
    die(json_encode(['error' => 'Session vypršela – obnov stránku.']));
}

$stmt = $pdo->prepare("SELECT * FROM prsi_hry WHERE kod = ?");
$stmt->execute([$kod]);
$hra = $stmt->fetch();

if (!$hra || $hra['stav'] === 'konec') {
    http_response_code(400);
    die(json_encode(['error' => 'Hra neexistuje nebo je ukončena.']));
}

$stmt = $pdo->prepare("SELECT karta FROM prsi_karty WHERE hra_id = ? AND hrac_id = ?");
$stmt->execute([$hra['id'], $hrac_id]);
$moje_karty = array_column($stmt->fetchAll(), 'karta');

function muzeZahrat($karta, $hod, $barva_hry) {
    $k_barva = substr($karta, 0, 1);
    $k_hodnota = substr($karta, 1);
    $h_barva = substr($hod, 0, 1);
    $h_hodnota = substr($hod, 1);
    return $k_hodnota === '7' || $k_barva === $barva_hry || $k_hodnota === $h_hodnota;
}

if (isset($input['karta'])) {
    $karta = $input['karta'];
    if ($hra['na_tahu'] !== $hrac_id || $hra['cekani_na_barvu'] || !in_array($karta, $moje_karty)) {
        http_response_code(400);
        die(json_encode(['error' => 'Není tvůj tah nebo nemáš tuto kartu.']));
    }
    if (!muzeZahrat($karta, $hra['hod_karta'], $hra['barva_hry'])) {
        http_response_code(400);
        die(json_encode(['error' => 'Tuto kartu nelze zahrát.']));
    }

    $pdo->prepare("DELETE FROM prsi_karty WHERE hra_id = ? AND hrac_id = ? AND karta = ?")
        ->execute([$hra['id'], $hrac_id, $karta]);
    $pdo->prepare("UPDATE prsi_hry SET hod_karta = ? WHERE id = ?")
        ->execute([$karta, $hra['id']]);

    $hodnota = substr($karta, 1);
    $dalsi_hrac = $hra['hrac1_id'] === $hrac_id ? $hra['hrac2_id'] : $hra['hrac1_id'];
    $update = [];

    if ($hodnota === '7') {
        $update['brat_karty'] = $hra['brat_karty'] + 2;
        $update['na_tahu'] = $dalsi_hrac;
    } elseif ($hodnota === 'J') {
        $update['cekani_na_barvu'] = $hrac_id;
    } elseif ($hodnota === 'A') {
        $update['na_tahu'] = $dalsi_hrac;
    } else {
        $update['na_tahu'] = $dalsi_hrac;
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM prsi_karty WHERE hra_id = ? AND hrac_id = ?");
    $stmt->execute([$hra['id'], $hrac_id]);
    if ($stmt->fetchColumn() == 0) {
        $update['stav'] = 'konec';
        $update['vitez_id'] = $hrac_id;
    }

    if (!empty($update)) {
        $set = [];
        $vals = [];
        foreach ($update as $col => $val) {
            $set[] = "$col = ?";
            $vals[] = $val;
        }
        $vals[] = $hra['id'];
        $sql = "UPDATE prsi_hry SET " . implode(', ', $set) . " WHERE id = ?";
        $pdo->prepare($sql)->execute($vals);
    }

    die(json_encode(['ok' => true]));
}

if (isset($input['barva'])) {
    $barva = $input['barva'];
    if (!in_array($barva, ['s','k','p','t']) || $hra['cekani_na_barvu'] !== $hrac_id) {
        http_response_code(400);
        die(json_encode(['error' => 'Neplatná barva nebo nejsi na řadě.']));
    }
    $dalsi_hrac = $hra['hrac1_id'] === $hrac_id ? $hra['hrac2_id'] : $hra['hrac1_id'];
    $pdo->prepare("UPDATE prsi_hry SET barva_hry = ?, cekani_na_barvu = NULL, na_tahu = ? WHERE id = ?")
        ->execute([$barva, $dalsi_hrac, $hra['id']]);
    die(json_encode(['ok' => true]));
}

die(json_encode(['ok' => true]));
?>