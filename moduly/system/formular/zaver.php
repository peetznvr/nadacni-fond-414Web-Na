<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['level'] ?? 0) !== 0) {
    die('Přístup odepřen.');
}

require_once $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';
$user_id = (int)$_SESSION['user_id'];

// Smazání starých dat
$pdo->prepare("DELETE FROM uzivatel_profil_nastaveni WHERE uzivatel_id = ?")->execute([$user_id]);
$pdo->prepare("DELETE FROM uzivatel_dovednosti WHERE uzivatel_id = ?")->execute([$user_id]);
$pdo->prepare("DELETE FROM uzivatel_role WHERE uzivatel_id = ?")->execute([$user_id]);
$pdo->prepare("DELETE FROM uzivatel_financni_podpora WHERE uzivatel_id = ?")->execute([$user_id]);
$pdo->prepare("DELETE FROM uzivatel_motivace WHERE uzivatel_id = ?")->execute([$user_id]);

// Profil
$prezdivka = $_POST['prezdivka'] ?? null;
$zobraz_jmeno = $_POST['zobraz_jmeno'] ?? 'jmeno';
$zobraz_fotku = isset($_POST['zobraz_fotku']) ? 1 : 0;
$datum_narozeni = !empty($_POST['datum_narozeni']) ? $_POST['datum_narozeni'] : null;
$dalsi_zprava = $_POST['otevrena_zprava'] ?? null;
$gdpr = isset($_POST['gdpr']) ? 1 : 0;

$pdo->prepare("
    INSERT INTO uzivatel_profil_nastaveni 
    (uzivatel_id, prezdivka, zobrazovat_jmeno, zobrazovat_fotku, datum_narozeni, dalsi_zprava, gdpr_souhlas)
    VALUES (?, ?, ?, ?, ?, ?, ?)
")->execute([$user_id, $prezdivka, $zobraz_jmeno, $zobraz_fotku, $datum_narozeni, $dalsi_zprava, $gdpr]);

// Role
if (!empty($_POST['postizeny_typ'])) {
    foreach ($_POST['postizeny_typ'] as $typ) {
        $pdo->prepare("INSERT INTO uzivatel_role (uzivatel_id, typ, detail) VALUES (?, 'postizeni', ?)")
            ->execute([$user_id, $typ]);
    }
}
if (!empty($_POST['pecejici_typ'])) {
    foreach ($_POST['pecejici_typ'] as $typ) {
        $pdo->prepare("INSERT INTO uzivatel_role (uzivatel_id, typ, detail) VALUES (?, 'pecujici', ?)")
            ->execute([$user_id, $typ]);
    }
}
if (!empty($_POST['rodic_typ'])) {
    foreach ($_POST['rodic_typ'] as $typ) {
        $pdo->prepare("INSERT INTO uzivatel_role (uzivatel_id, typ, detail) VALUES (?, 'rodic', ?)")
            ->execute([$user_id, $typ]);
    }
}

// Dovednosti
$dovednosti_kategorie = ['it_web', 'komunikace', 'pravo_finance', 'fundraising', 'fyzicka', 'mentoring'];
foreach ($dovednosti_kategorie as $klic) {
    if (!empty($_POST["dovednosti_$klic"])) {
        foreach ($_POST["dovednosti_$klic"] as $dovednost) {
            $pdo->prepare("INSERT INTO uzivatel_dovednosti (uzivatel_id, kategorie, dovednost) VALUES (?, ?, ?)")
                ->execute([$user_id, $klic, $dovednost]);
        }
    }
}

// Jiná profese / dovednosti
if (!empty($_POST['jina_profese'])) {
    $pdo->prepare("INSERT INTO uzivatel_dovednosti (uzivatel_id, kategorie, dovednost) VALUES (?, 'jina_profese', ?)")
        ->execute([$user_id, $_POST['jina_profese']]);
}
if (!empty($_POST['jine_dovednosti'])) {
    $pdo->prepare("INSERT INTO uzivatel_dovednosti (uzivatel_id, kategorie, dovednost) VALUES (?, 'jine_dovednosti', ?)")
        ->execute([$user_id, $_POST['jine_dovednosti']]);
}

// Finanční podpora
if (isset($_POST['financni_pomoc']) && !empty($_POST['financni_typ'])) {
    $pdo->prepare("INSERT INTO uzivatel_financni_podpora (uzivatel_id, typ, chce_pomahat) VALUES (?, ?, 1)")
        ->execute([$user_id, $_POST['financni_typ']]);
}

// Motivace
if (!empty($_POST['motivace'])) {
    foreach ($_POST['motivace'] as $motiv) {
        $pdo->prepare("INSERT INTO uzivatel_motivace (uzivatel_id, motiv) VALUES (?, ?)")
            ->execute([$user_id, $motiv]);
    }
}

header("Location: hotovo.php");
exit;
?>