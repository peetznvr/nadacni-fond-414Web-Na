<?php
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) die('Chyba: Neplatné ID.');

$stmt = $pdo->prepare("SELECT * FROM uzivatele WHERE id = ?");
$stmt->execute([$id]);
$k = $stmt->fetch();
if (!$k) die('Kontakt neexistuje.');

$message = '';

// Pomocná funkce pro převod na datetime-local
function toLocal($dt) {
    return $dt && $dt !== '0000-00-00 00:00:00' ? str_replace(' ', 'T', substr($dt, 0, 16)) : '';
}

// Uložení změn
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    $allowed = [
        'email', 'www', 'jmeno', 'prijmeni', 'adresa_ulice', 'adresa_mesto',
        'adresa_psc', 'adresa_stat', 'typ', 'vztah_k_nf', 'zobraz_jmeno',
        'nick', 'pohlavi', 'telefon', 'oblast', 'cas', 'misto', 'heslo',
        'level', 'stav', 'schvalen', 'foto_path', 'zobraz_fotku',
        'oblast_pusobeni', 'role', 'dovednosti', 'dovednosti_list',
        'chce_financne_pomahat', 'celkem_darovano', 'posledni_dar',
        'datum_posledniho_daru', 'motivace', 'gdpr_souhlas', 'pribehy',
        'poznamka', 'posledni_kontakt', 'level_popis', 'datum_vztahu',
        'datum_vytvoreni', 'reset_token', 'reset_token_expires'
    ];

    $data = [];
    foreach ($allowed as $col) {
        $data[$col] = $_POST[$col] ?? null;
    }

    // Checkboxy → 0/1
    $bools = ['dulezity', 'zobraz_jmeno', 'schvalen', 'zobraz_fotku', 'chce_financne_pomahat'];
    foreach ($bools as $b) {
        $data[$b] = isset($_POST[$b]) ? 1 : 0;
    }

    // Datumová pole → pokud prázdné, nastav NULL
    $nullable_dates = [
        'datum_narozeni', 'gdpr_souhlas', 'posledni_kontakt',
        'datum_vztahu', 'datum_vytvoreni', 'reset_token_expires',
        'datum_posledniho_daru' // 👈 Toto bylo hlavní problémem!
    ];
    foreach ($nullable_dates as $field) {
        if (isset($_POST[$field]) && trim($_POST[$field]) === '') {
            $data[$field] = null;
        } else {
            // Pokud je vyplněno, převeďme na MySQL formát
            if (isset($_POST[$field]) && $_POST[$field]) {
                if ($field === 'datum_posledniho_daru') {
                    // DATE -> YYYY-MM-DD
                    $data[$field] = $_POST[$field];
                } else {
                    // DATETIME -> YYYY-MM-DD HH:MM:SS
                    $data[$field] = str_replace('T', ' ', $_POST[$field]) . ':00';
                }
            }
        }
    }

    // Čísla
    $data['level'] = (int)($data['level'] ?? 1);
    $data['celkem_darovano'] = str_replace(' ', '', str_replace(',', '.', $data['celkem_darovano'] ?? 0));
    $data['posledni_dar'] = str_replace(' ', '', str_replace(',', '.', $data['posledni_dar'] ?? 0));

    // Heslo – pokud prázdné, nepřepisujeme
    if (empty($_POST['heslo'])) {
        unset($data['heslo']);
    }

    try {
        $set = [];
        $params = [];
        foreach ($data as $col => $val) {
            $set[] = "`$col` = ?";
            $params[] = $val;
        }
        $params[] = $id;

        $sql = "UPDATE uzivatele SET " . implode(', ', $set) . " WHERE id = ?";
        $pdo->prepare($sql)->execute($params);
        $message = '<div class="alert alert-success">Záznam uložen.</div>';
    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger">Chyba: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Detail kontaktu</title>
    <style>
        body { background:#1e1e1e; color:#d4d4d4; font-family:Arial, sans-serif; padding:20px; }
        .form-group { margin:12px 0; display:flex; gap:12px; align-items:center; }
        .form-group label { width:220px; font-weight:bold; }
        .form-group input, .form-group select, .form-group textarea {
            padding:6px; background:#333; color:#fff; border:1px solid #555; width:100%; max-width:400px;
        }
        .form-group textarea { min-height:60px; resize:vertical; }
        .btn { padding:8px 16px; background:#2d2d2d; color:#d4d4d4; border:1px solid #555; cursor:pointer; }
        .btn-blue { background:#007bff; color:white; }
        .alert { padding:10px; margin:15px 0; border-radius:4px; }
        .alert-success { background:#285028; }
        .alert-danger { background:#502828; }
        .section { margin:24px 0; padding:16px; background:#252525; border-radius:6px; }
        .section h3 { margin-top:0; border-bottom:1px solid #444; padding-bottom:6px; }
    </style>
</head>
<body>

<h2>📋 Detail kontaktu</h2>
<a href="index.php" class="btn">← Zpět</a>

<?php if ($message): ?><?= $message ?><?php endif; ?>

<form method="POST">

<!-- Základní identifikace -->
<div class="section">
    <h3>🆔 Identifikace</h3>
    <div class="form-group">
        <label>ID</label>
        <input type="text" value="<?= (int)$k['id'] ?>" readonly style="background:#444;">
    </div>
    <div class="form-group">
        <label>Datum registrace</label>
        <input type="datetime-local" value="<?= toLocal($k['datum_registrace'] ?? '') ?>" readonly style="background:#444;">
    </div>
    <div class="form-group">
        <label>Created at</label>
        <input type="datetime-local" value="<?= toLocal($k['created_at'] ?? '') ?>" readonly style="background:#444;">
    </div>
    <div class="form-group">
        <label>Datum vytvoření</label>
        <input type="datetime-local" name="datum_vytvoreni" value="<?= toLocal($k['datum_vytvoreni'] ?? '') ?>">
    </div>
    <div class="form-group">
        <label>Datum vztahu</label>
        <input type="datetime-local" name="datum_vztahu" value="<?= toLocal($k['datum_vztahu'] ?? '') ?>">
    </div>
    <div class="form-group">
        <label>Poslední kontakt</label>
        <input type="datetime-local" name="posledni_kontakt" value="<?= toLocal($k['posledni_kontakt'] ?? '') ?>">
    </div>
</div>

<!-- Kontaktní údaje -->
<div class="section">
    <h3>📞 Kontakty</h3>
    <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($k['email'] ?? '') ?>">
    </div>
    <div class="form-group">
        <label>Telefon</label>
        <input type="text" name="telefon" value="<?= htmlspecialchars($k['telefon'] ?? '') ?>">
    </div>
    <div class="form-group">
        <label>WWW</label>
        <input type="url" name="www" value="<?= htmlspecialchars($k['www'] ?? '') ?>">
    </div>
    <div class="form-group">
        <label>Heslo</label>
        <input type="password" name="heslo" placeholder="Zadejte pro změnu">
    </div>
</div>

<!-- Osobní údaje -->
<div class="section">
    <h3>👤 Osobní údaje</h3>
    <div class="form-group">
        <label>Jméno</label>
        <input type="text" name="jmeno" value="<?= htmlspecialchars($k['jmeno'] ?? '') ?>">
    </div>
    <div class="form-group">
        <label>Příjmení</label>
        <input type="text" name="prijmeni" value="<?= htmlspecialchars($k['prijmeni'] ?? '') ?>">
    </div>
    <div class="form-group">
        <label>Pohlaví</label>
        <select name="pohlavi">
            <option value=""></option>
            <option value="muž" <?= $k['pohlavi'] === 'muž' ? 'selected' : '' ?>>Muž</option>
            <option value="žena" <?= $k['pohlavi'] === 'žena' ? 'selected' : '' ?>>Žena</option>
            <option value="jiné" <?= $k['pohlavi'] === 'jiné' ? 'selected' : '' ?>>Jiné</option>
        </select>
    </div>
    <div class="form-group">
        <label>Datum narození</label>
        <input type="datetime-local" name="datum_narozeni" value="<?= toLocal($k['datum_narozeni'] ?? '') ?>">
    </div>
    <div class="form-group">
        <label>Důležitý</label>
        <input type="checkbox" name="dulezity" <?= $k['dulezity'] ? 'checked' : '' ?>>
    </div>
    <div class="form-group">
        <label>Zobrazit jméno</label>
        <input type="checkbox" name="zobraz_jmeno" <?= $k['zobraz_jmeno'] ? 'checked' : '' ?>>
    </div>
    <div class="form-group">
        <label>Nick</label>
        <input type="text" name="nick" value="<?= htmlspecialchars($k['nick'] ?? '') ?>">
    </div>
</div>

<!-- Adresa -->
<div class="section">
    <h3>📬 Adresa</h3>
    <div class="form-group">
        <label>Ulice</label>
        <input type="text" name="adresa_ulice" value="<?= htmlspecialchars($k['adresa_ulice'] ?? '') ?>">
    </div>
    <div class="form-group">
        <label>Město</label>
        <input type="text" name="adresa_mesto" value="<?= htmlspecialchars($k['adresa_mesto'] ?? '') ?>">
    </div>
    <div class="form-group">
        <label>PSČ</label>
        <input type="text" name="adresa_psc" value="<?= htmlspecialchars($k['adresa_psc'] ?? '') ?>">
    </div>
    <div class="form-group">
        <label>Stát</label>
        <input type="text" name="adresa_stat" value="<?= htmlspecialchars($k['adresa_stat'] ?? '') ?>">
    </div>
</div>

<!-- Typ a vztah -->
<div class="section">
    <h3>🧩 Typ a vztah</h3>
    <div class="form-group">
        <label>Typ</label>
        <select name="typ">
            <option value="">-- Vyberte --</option>
            <option value="osoba" <?= $k['typ'] === 'osoba' ? 'selected' : '' ?>>Osoba</option>
            <option value="firma" <?= $k['typ'] === 'firma' ? 'selected' : '' ?>>Firma</option>
            <option value="interni_uzivatel" <?= $k['typ'] === 'interni_uzivatel' ? 'selected' : '' ?>>Interní uživatel</option>
        </select>
    </div>
    <div class="form-group">
        <label>Vztah k NF</label>
        <input type="text" name="vztah_k_nf" value="<?= htmlspecialchars($k['vztah_k_nf'] ?? '') ?>">
    </div>
</div>

<!-- CRM a finance -->
<div class="section">
    <h3>💰 CRM & Finance</h3>
    <div class="form-group">
        <label>Level</label>
        <input type="number" name="level" min="1" max="10" value="<?= (int)($k['level'] ?? 1) ?>">
    </div>
    <div class="form-group">
        <label>Level popis</label>
        <input type="text" name="level_popis" value="<?= htmlspecialchars($k['level_popis'] ?? '') ?>">
    </div>
    <div class="form-group">
        <label>Stav</label>
        <select name="stav">
            <option value="aktivni" <?= $k['stav'] === 'aktivni' ? 'selected' : '' ?>>Aktivní</option>
            <option value="neaktivni" <?= $k['stav'] === 'neaktivni' ? 'selected' : '' ?>>Neaktivní</option>
            <option value="archiv" <?= $k['stav'] === 'archiv' ? 'selected' : '' ?>>Archiv</option>
        </select>
    </div>
    <div class="form-group">
        <label>Schválen</label>
        <input type="checkbox" name="schvalen" <?= $k['schvalen'] ? 'checked' : '' ?>>
    </div>
    <div class="form-group">
        <label>Celkem darováno</label>
        <input type="text" name="celkem_darovano" value="<?= number_format($k['celkem_darovano'] ?? 0, 2, ',', ' ') ?>">
    </div>
    <div class="form-group">
        <label>Poslední dar</label>
        <input type="text" name="posledni_dar" value="<?= number_format($k['posledni_dar'] ?? 0, 2, ',', ' ') ?>">
    </div>
    <div class="form-group">
        <label>Datum posledního daru</label>
        <input type="date" name="datum_posledniho_daru" value="<?= ($k['datum_posledniho_daru'] && $k['datum_posledniho_daru'] !== '0000-00-00') ? substr($k['datum_posledniho_daru'], 0, 10) : '' ?>">
    </div>
    <div class="form-group">
        <label>Chce finančně pomáhat</label>
        <input type="checkbox" name="chce_financne_pomahat" <?= $k['chce_financne_pomahat'] ? 'checked' : '' ?>>
    </div>
    <div class="form-group">
        <label>Motivace</label>
        <textarea name="motivace"><?= htmlspecialchars($k['motivace'] ?? '') ?></textarea>
    </div>
</div>

<!-- Obrázek a viditelnost -->
<div class="section">
    <h3>🖼️ Foto</h3>
    <div class="form-group">
        <label>Cesta k fotce</label>
        <input type="text" name="foto_path" value="<?= htmlspecialchars($k['foto_path'] ?? '') ?>">
    </div>
    <div class="form-group">
        <label>Zobrazit fotku</label>
        <input type="checkbox" name="zobraz_fotku" <?= $k['zobraz_fotku'] ? 'checked' : '' ?>>
    </div>
</div>

<!-- Role a dovednosti -->
<div class="section">
    <h3>🛠️ Role a dovednosti</h3>
    <div class="form-group">
        <label>Oblast působení</label>
        <input type="text" name="oblast_pusobeni" value="<?= htmlspecialchars($k['oblast_pusobeni'] ?? '') ?>">
    </div>
    <div class="form-group">
        <label>Role</label>
        <input type="text" name="role" value="<?= htmlspecialchars($k['role'] ?? '') ?>" placeholder="např. postizeny,pecujici">
    </div>
    <div class="form-group">
        <label>Dovednosti</label>
        <input type="text" name="dovednosti" value="<?= htmlspecialchars($k['dovednosti'] ?? '') ?>" placeholder="např. it_web,komunikace_marketing">
    </div>
    <div class="form-group">
        <label>Dovednosti (text)</label>
        <textarea name="dovednosti_list"><?= htmlspecialchars($k['dovednosti_list'] ?? '') ?></textarea>
    </div>
</div>

<!-- Čas a místo -->
<div class="section">
    <h3>🕒 Čas a místo</h3>
    <div class="form-group">
        <label>Oblast</label>
        <input type="text" name="oblast" value="<?= htmlspecialchars($k['oblast'] ?? '') ?>">
    </div>
    <div class="form-group">
        <label>Čas</label>
        <input type="text" name="cas" value="<?= htmlspecialchars($k['cas'] ?? '') ?>">
    </div>
    <div class="form-group">
        <label>Místo</label>
        <input type="text" name="misto" value="<?= htmlspecialchars($k['misto'] ?? '') ?>">
    </div>
</div>

<!-- GDPR a reset hesla -->
<div class="section">
    <h3>🔒 GDPR & Bezpečnost</h3>
    <div class="form-group">
        <label>GDPR souhlas</label>
        <input type="datetime-local" name="gdpr_souhlas" value="<?= toLocal($k['gdpr_souhlas'] ?? '') ?>">
    </div>
    <div class="form-group">
        <label>Reset token</label>
        <input type="text" name="reset_token" value="<?= htmlspecialchars($k['reset_token'] ?? '') ?>">
    </div>
    <div class="form-group">
        <label>Reset token expirace</label>
        <input type="datetime-local" name="reset_token_expires" value="<?= toLocal($k['reset_token_expires'] ?? '') ?>">
    </div>
</div>

<!-- Textová pole -->
<div class="section">
    <h3>📝 Texty</h3>
    <div class="form-group">
        <label>Příběhy</label>
        <textarea name="pribehy"><?= htmlspecialchars($k['pribehy'] ?? '') ?></textarea>
    </div>
    <div class="form-group">
        <label>Poznámka</label>
        <textarea name="poznamka"><?= htmlspecialchars($k['poznamka'] ?? '') ?></textarea>
    </div>
</div>

<button type="submit" name="save" class="btn btn-blue">💾 Uložit změny</button>

</form>

</body>
</html>