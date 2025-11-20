<?php
require $_SERVER['DOCUMENT_ROOT'] . '/moduly/level_01/dashboard.php';

if ($current_user['level'] < 10) {
    header('Location: /moduly/level_01/novinky/');
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    die('Chybí ID kontaktu.');
}

// Načteme existující kontakt
$stmt = $pdo->prepare("SELECT * FROM crm WHERE id = ?");
$stmt->execute([$id]);
$kontakt = $stmt->fetch();

if (!$kontakt) {
    die('Kontakt nenalezen.');
}

if ($_POST) {
    $typ = $_POST['typ'] ?? 'osoba';
    $data = [
        'typ' => $typ,
        'jmeno' => trim($_POST['jmeno'] ?? ''),
        'prijmeni' => trim($_POST['prijmeni'] ?? ''),
        'firma' => trim($_POST['firma'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'telefon' => trim($_POST['telefon'] ?? ''),
        'adresa' => trim($_POST['adresa'] ?? ''),
        'poznamka' => trim($_POST['poznamka'] ?? ''),
        'id' => $id
    ];

    $stmt = $pdo->prepare("
        UPDATE crm SET
            typ = :typ,
            jmeno = :jmeno,
            prijmeni = :prijmeni,
            firma = :firma,
            email = :email,
            telefon = :telefon,
            adresa = :adresa,
            poznamka = :poznamka,
            upraveno = NOW()
        WHERE id = :id
    ");
    $stmt->execute($data);
    header("Location: detail.php?id=$id&msg=upraveno");
    exit;
}
?>

<h2>Úprava kontaktu</h2>

<form method="post" style="max-width: 600px;">
    <label><input type="radio" name="typ" value="osoba" <?= $kontakt['typ'] === 'osoba' ? 'checked' : '' ?>> Osoba</label>
    <label><input type="radio" name="typ" value="firma" <?= $kontakt['typ'] === 'firma' ? 'checked' : '' ?>> Firma</label>
    <label><input type="radio" name="typ" value="interni_uzivatel" <?= $kontakt['typ'] === 'interni_uzivatel' ? 'checked' : '' ?> disabled> Interní uživatel</label>

    <div id="osoba-fields">
        <input type="text" name="jmeno" value="<?= htmlspecialchars($kontakt['jmeno']) ?>" placeholder="Jméno" required style="width:100%; margin:8px 0;">
        <input type="text" name="prijmeni" value="<?= htmlspecialchars($kontakt['prijmeni']) ?>" placeholder="Příjmení" style="width:100%; margin:8px 0;">
    </div>

    <div id="firma-field" style="<?= $kontakt['typ'] === 'firma' ? '' : 'display:none;' ?>">
        <input type="text" name="firma" value="<?= htmlspecialchars($kontakt['firma']) ?>" placeholder="Název firmy" style="width:100%; margin:8px 0;">
    </div>

    <input type="email" name="email" value="<?= htmlspecialchars($kontakt['email']) ?>" placeholder="E-mail" style="width:100%; margin:8px 0;">
    <input type="tel" name="telefon" value="<?= htmlspecialchars($kontakt['telefon']) ?>" placeholder="Telefon" style="width:100%; margin:8px 0;">
    <textarea name="adresa" placeholder="Adresa" rows="2" style="width:100%; margin:8px 0;"><?= htmlspecialchars($kontakt['adresa']) ?></textarea>
    <textarea name="poznamka" placeholder="Poznámka" rows="3" style="width:100%; margin:8px 0;"><?= htmlspecialchars($kontakt['poznamka']) ?></textarea>

    <button type="submit" class="btn btn-blue">Uložit změny</button>
    <a href="detail.php?id=<?= $id ?>" class="btn">Zpět</a>
</form>

<script>
document.querySelectorAll('input[name="typ"]').forEach(radio => {
    radio.addEventListener('change', () => {
        const osoba = document.getElementById('osoba-fields');
        const firma = document.getElementById('firma-field');
        if (radio.value === 'firma') {
            osoba.style.display = 'none';
            firma.style.display = 'block';
        } else {
            osoba.style.display = 'block';
            firma.style.display = 'none';
        }
    });
});
</script>