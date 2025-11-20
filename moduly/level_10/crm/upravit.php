<?php
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id) {
        // Povolené sloupce – stejné jako předtím
        $povolene = ['jmeno', 'prijmeni', 'firma', 'email', 'telefon', 'poznamka', 'zdroj', 'typ', 'level', 'stav'];
        $data = [];

        foreach ($povolene as $col) {
            $data[$col] = trim($_POST[$col] ?? '');
        }

        // Zvláštní zpracování pro 'dulezity'
        $dulezity = isset($_POST['dulezity']) ? 1 : 0;

        // Ošetření levelu a stavu
        $data['level'] = (int)$data['level'];
        if ($data['level'] < 0 || $data['level'] > 11) $data['level'] = 1;

        if (!in_array($data['stav'], ['aktivni', 'neaktivni', 'pozastaveno', 'archiv'])) {
            $data['stav'] = 'aktivni';
        }

        // Uložení
        $sql = "UPDATE uzivatele SET 
                    jmeno = ?, prijmeni = ?, firma = ?, email = ?, telefon = ?, 
                    poznamka = ?, zdroj = ?, typ = ?, level = ?, stav = ?, dulezity = ?
                WHERE id = ?";
        $pdo->prepare($sql)->execute([
            $data['jmeno'], $data['prijmeni'], $data['firma'], $data['email'], $data['telefon'],
            $data['poznamka'], $data['zdroj'], $data['typ'], $data['level'], $data['stav'], $dulezity,
            $id
        ]);
    }
    header('Location: index.php?' . http_build_query($_GET));
    exit;
}

// Načtení kontaktu
$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    die('Chybí ID kontaktu.');
}

$kontakt = $pdo->prepare("SELECT * FROM uzivatele WHERE id = ?");
$kontakt->execute([$id]);
$k = $kontakt->fetch(PDO::FETCH_ASSOC);
if (!$k) {
    die('Kontakt nenalezen.');
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Upravit kontakt</title>
    <style>
        body { font-family: Arial, sans-serif; background: #1e1e1e; color: #d4d4d4; padding: 20px; }
        .form-group { margin: 12px 0; }
        label { display: inline-block; width: 150px; }
        input, select, textarea { width: 300px; padding: 6px; background: #2d2d2d; color: #d4d4d4; border: 1px solid #3c3c3c; }
        .btn { padding: 8px 16px; margin: 4px; background: #2d2d2d; color: #d4d4d4; border: 1px solid #3c3c3c; text-decoration: none; display: inline-block; }
        .btn-save { background: #28a745; color: white; }
    </style>
</head>
<body>

<h2>Upravit kontakt: <?= htmlspecialchars($k['jmeno'] . ' ' . $k['prijmeni']) ?></h2>

<form method="POST">
    <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">

    <div class="form-group">
        <label>Jméno:</label>
        <input type="text" name="jmeno" value="<?= htmlspecialchars($k['jmeno']) ?>">
    </div>
    <div class="form-group">
        <label>Příjmení:</label>
        <input type="text" name="prijmeni" value="<?= htmlspecialchars($k['prijmeni']) ?>">
    </div>
    <div class="form-group">
        <label>Firma:</label>
        <input type="text" name="firma" value="<?= htmlspecialchars($k['firma']) ?>">
    </div>
    <div class="form-group">
        <label>Email:</label>
        <input type="email" name="email" value="<?= htmlspecialchars($k['email']) ?>">
    </div>
    <div class="form-group">
        <label>Telefon:</label>
        <input type="text" name="telefon" value="<?= htmlspecialchars($k['telefon']) ?>">
    </div>
    <div class="form-group">
        <label>Typ:</label>
        <select name="typ">
            <option value="osoba" <?= $k['typ'] === 'osoba' ? 'selected' : '' ?>>Osoba</option>
            <option value="firma" <?= $k['typ'] === 'firma' ? 'selected' : '' ?>>Firma</option>
            <option value="interni_uzivatel" <?= $k['typ'] === 'interni_uzivatel' ? 'selected' : '' ?>>Interní</option>
        </select>
    </div>
    <div class="form-group">
        <label>Level:</label>
        <input type="number" name="level" min="0" max="11" value="<?= (int)$k['level'] ?>">
    </div>
    <div class="form-group">
        <label>Stav:</label>
        <select name="stav">
            <option value="aktivni" <?= $k['stav'] === 'aktivni' ? 'selected' : '' ?>>Aktivní</option>
            <option value="neaktivni" <?= $k['stav'] === 'neaktivni' ? 'selected' : '' ?>>Neaktivní</option>
            <option value="pozastaveno" <?= $k['stav'] === 'pozastaveno' ? 'selected' : '' ?>>Pozastaveno</option>
            <option value="archiv" <?= $k['stav'] === 'archiv' ? 'selected' : '' ?>>Archiv</option>
        </select>
    </div>
    <div class="form-group">
        <label>Důležitý:</label>
        <input type="checkbox" name="dulezity" value="1" <?= $k['dulezity'] ? 'checked' : '' ?>>
    </div>
    <div class="form-group">
        <label>Poznámka:</label>
        <textarea name="poznamka" rows="3"><?= htmlspecialchars($k['poznamka']) ?></textarea>
    </div>
    <div class="form-group">
        <label>Zdroj:</label>
        <input type="text" name="zdroj" value="<?= htmlspecialchars($k['zdroj']) ?>">
    </div>

    <button type="submit" class="btn btn-save">💾 Uložit změny</button>
    <a href="index.php" class="btn">← Zpět na přehled</a>
</form>

</body>
</html>