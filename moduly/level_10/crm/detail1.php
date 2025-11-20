<?php
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) die('Chyba: Neplatne ID.');

$stmt = $pdo->prepare("SELECT * FROM uzivatele WHERE id = ?");
$stmt->execute([$id]);
$k = $stmt->fetch();
if (!$k) die('Kontakt neexistuje.');

$message = '';

// Pridani interakce
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_interakce'])) {
    $typ = trim($_POST['interakce_typ'] ?? '');
    $popis = trim($_POST['interakce_popis'] ?? '');
    $datum = trim($_POST['interakce_datum'] ?? date('Y-m-d H:i:s'));

    if (!$typ || !$popis) {
        $message = '<div class="alert alert-danger">Vyplnte typ a popis interakce.</div>';
    } else {
        try {
            $pdo->prepare("INSERT INTO crm_interakce (crm_id, typ, popis, datum) VALUES (?, ?, ?, ?)")->execute([$id, $typ, $popis, $datum]);
            $pdo->prepare("UPDATE uzivatele SET posledni_interakce = ? WHERE id = ?")->execute([$datum, $id]);
            $message = '<div class="alert alert-success">Interakce pridana.</div>';
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Chyba: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}

// Pridani akce
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_akce'])) {
    $typ = trim($_POST['akce_typ'] ?? '');
    $popis = trim($_POST['akce_popis'] ?? '');
    $planovane = trim($_POST['akce_planovane'] ?? '');

    if (!$typ || !$popis || !$planovane) {
        $message = '<div class="alert alert-danger">Vyplnte vsechna pole akce.</div>';
    } else {
        try {
            $pdo->prepare("INSERT INTO crm_akce (crm_id, typ, popis, planovane_datum) VALUES (?, ?, ?, ?)")->execute([$id, $typ, $popis, $planovane]);
            $message = '<div class="alert alert-success">Akce naplanovana.</div>';
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Chyba: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}

// Nacteni interakci a akci
$interakce_stmt = $pdo->prepare("SELECT * FROM crm_interakce WHERE crm_id = ? ORDER BY datum DESC");
$interakce_stmt->execute([$id]);
$interakce = $interakce_stmt->fetchAll();

$akce_stmt = $pdo->prepare("SELECT * FROM crm_akce WHERE crm_id = ? AND dokonceno = 0 ORDER BY planovane_datum ASC");
$akce_stmt->execute([$id]);
$akce = $akce_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Detail kontaktu</title>
    <link rel="stylesheet" href="css.css">
</head>
<body>

<h2>📋 Detail kontaktu</h2>

<a href="index.php" class="btn btn-purple">← Zpet</a>

<?php if ($message): ?>
    <?= $message ?>
<?php endif; ?>

<div class="karta">
    <h3>
        <?php if ($k['typ'] === 'firma'): ?>
            🏢 <?= htmlspecialchars($k['firma'] ?? $k['jmeno']) ?>
        <?php elseif ($k['typ'] === 'interni_uzivatel'): ?>
            👤 <?= htmlspecialchars($k['jmeno']) ?>
        <?php else: ?>
            👤 <?= htmlspecialchars(trim(($k['jmeno'] ?? '') . ' ' . ($k['prijmeni'] ?? ''))) ?>
        <?php endif; ?>
    </h3>
    <p><strong>Email:</strong> <?= htmlspecialchars($k['email'] ?? '–') ?></p>
    <p><strong>Telefon:</strong> <?= htmlspecialchars($k['telefon'] ?? '–') ?></p>
    <p><strong>Poznamka:</strong> <?= nl2br(htmlspecialchars($k['poznamka'] ?? '')) ?></p>
    <p><strong>Vytvoreno:</strong> <?= $k['created_at'] ?></p>
    <p><strong>Posledni interakce:</strong> <?= $k['posledni_interakce'] ?: '–' ?></p>
</div>

<!-- Pridani interakce -->
<h3>➕ Pridat interakci</h3>
<form method="POST">
    <select name="interakce_typ" required>
        <option value="">-- Vyberte --</option>
        <option value="volani">Volani</option>
        <option value="email">Email</option>
        <option value="schuzka">Schuzka</option>
    </select>
    <input type="datetime-local" name="interakce_datum" value="<?= date('Y-m-d\TH:i') ?>" required>
    <textarea name="interakce_popis" rows="3" required></textarea>
    <input type="hidden" name="add_interakce" value="1">
    <button type="submit" class="btn btn-blue">Pridat</button>
</form>

<!-- Historie -->
<h3>📜 Historie</h3>
<?php foreach ($interakce as $i): ?>
    <div><?= htmlspecialchars($i['typ']) ?> – <?= $i['datum'] ?><br><?= nl2br(htmlspecialchars($i['popis'])) ?></div>
<?php endforeach; ?>

<!-- Pridani akce -->
<h3>📅 Naplanovat akci</h3>
<form method="POST">
    <select name="akce_typ" required>
        <option value="">-- Vyberte --</option>
        <option value="schuzka">Schuzka</option>
        <option value="upominka">Upominka</option>
    </select>
    <input type="datetime-local" name="akce_planovane" required>
    <textarea name="akce_popis" rows="3" required></textarea>
    <input type="hidden" name="add_akce" value="1">
    <button type="submit" class="btn btn-green">Naplanovat</button>
</form>

<!-- Planovane akce -->
<h3>🗓️ Planovane akce</h3>
<?php foreach ($akce as $a): ?>
    <div><?= htmlspecialchars($a['typ']) ?> – <?= $a['planovane_datum'] ?><br><?= nl2br(htmlspecialchars($a['popis'])) ?></div>
<?php endforeach; ?>

</body>
</html>