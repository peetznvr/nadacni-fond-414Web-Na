<?php
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

$message = '';

// Vytvoření nového kontaktu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create'])) {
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

    // Datetime pole – pokud prázdné, ponecháme NULL
    $datetime_fields = ['datum_narozeni', 'gdpr_souhlas', 'posledni_kontakt', 'datum_vztahu', 'datum_vytvoreni', 'reset_token_expires'];
    foreach ($datetime_fields as $field) {
        if (isset($_POST[$field]) && $_POST[$field]) {
            $data[$field] = str_replace('T', ' ', $_POST[$field]) . ':00';
        } else {
            $data[$field] = null;
        }
    }

    // Datum posledního daru (DATE, ne DATETIME)
    $data['datum_posledniho_daru'] = !empty($_POST['datum_posledniho_daru']) ? $_POST['datum_posledniho_daru'] : null;

    // Čísla
    $data['level'] = (int)($data['level'] ?? 1);
    $data['celkem_darovano'] = str_replace(' ', '', str_replace(',', '.', $data['celkem_darovano'] ?? 0));
    $data['posledni_dar'] = str_replace(' ', '', str_replace(',', '.', $data['posledni_dar'] ?? 0));

    // Heslo – pokud zadáno, jinak NULL
    if (empty($data['heslo'])) {
        $data['heslo'] = null;
    }

    // Systémová pole
    $now = date('Y-m-d H:i:s');
    $data['created_at'] = $now;
    $data['datum_registrace'] = $now;

    try {
        $cols = [];
        $placeholders = [];
        $values = [];
        foreach ($data as $col => $val) {
            $cols[] = "`$col`";
            $placeholders[] = "?";
            $values[] = $val;
        }

        $sql = "INSERT INTO uzivatele (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);

        $new_id = $pdo->lastInsertId();
        header("Location: detail.php?id=$new_id");
        exit;
    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger">Chyba: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Nový kontakt</title>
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
        .btn-purple { background:#6f42c1; color:white; }
        .alert { padding:10px; margin:15px 0; border-radius:4px; }
        .alert-danger { background:#502828; }
        .section { margin:24px 0; padding:16px; background:#252525; border-radius:6px; }
        .section h3 { margin-top:0; border-bottom:1px solid #444; padding-bottom:6px; }
    </style>
</head>
<body>

<h2>➕ Nový kontakt</h2>
<a href="index.php" class="btn btn-purple">← Zpět na seznam</a>

<?php if ($message): ?><?= $message ?><?php endif; ?>

<form method="POST">

<!-- Kontaktní údaje -->
<div class="section">
    <h3>📞 Kontakty</h3>
    <div class="form-group">
        <label>Email *</label>
        <input type="email" name="email" required>
    </div>
    <div class="form-group">
        <label>Telefon</label>
        <input type="text" name="telefon">
    </div>
    <div class="form-group">
        <label>WWW</label>
        <input type="url" name="www">
    </div>
    <div class="form-group">
        <label>Heslo</label>
        <input type="password" name="heslo">
    </div>
</div>

<!-- Osobní údaje -->
<div class="section">
    <h3>👤 Osobní údaje</h3>
    <div class="form-group">
        <label>Jméno</label>
        <input type="text" name="jmeno">
    </div>
    <div class="form-group">
        <label>Příjmení</label>
        <input type="text" name="prijmeni">
    </div>
    <div class="form-group">
        <label>Pohlaví</label>
        <select name="pohlavi">
            <option value=""></option>
            <option value="muž">Muž</option>
            <option value="žena">Žena</option>
            <option value="jiné">Jiné</option>
        </select>
    </div>
    <div class="form-group">
        <label>Datum narození</label>
        <input type="datetime-local" name="datum_narozeni">
    </div>
    <div class="form-group">
        <label>Důležitý</label>
        <input type="checkbox" name="dulezity">
    </div>
    <div class="form-group">
        <label>Zobrazit jméno</label>
        <input type="checkbox" name="zobraz_jmeno">
    </div>
    <div class="form-group">
        <label>Nick</label>
        <input type="text" name="nick">
    </div>
</div>

<!-- Adresa -->
<div class="section">
    <h3>📬 Adresa</h3>
    <div class="form-group">
        <label>Ulice</label>
        <input type="text" name="adresa_ulice">
    </div>
    <div class="form-group">
        <label>Město</label>
        <input type="text" name="adresa_mesto">
    </div>
    <div class="form-group">
        <label>PSČ</label>
        <input type="text" name="adresa_psc">
    </div>
    <div class="form-group">
        <label>Stát</label>
        <input type="text" name="adresa_stat" value="ČR">
    </div>
</div>

<!-- Typ a vztah -->
<div class="section">
    <h3>🧩 Typ a vztah</h3>
    <div class="form-group">
        <label>Typ *</label>
        <select name="typ" required>
            <option value="">-- Vyberte --</option>
            <option value="osoba">Osoba</option>
            <option value="firma">Firma</option>
            <option value="interni_uzivatel">Interní uživatel</option>
        </select>
    </div>
    <div class="form-group">
        <label>Vztah k NF</label>
        <input type="text" name="vztah_k_nf">
    </div>
</div>

<!-- CRM a finance -->
<div class="section">
    <h3>💰 CRM & Finance</h3>
    <div class="form-group">
        <label>Level</label>
        <input type="number" name="level" min="1" max="10" value="1">
    </div>
    <div class="form-group">
        <label>Level popis</label>
        <input type="text" name="level_popis">
    </div>
    <div class="form-group">
        <label>Stav</label>
        <select name="stav">
            <option value="aktivni">Aktivní</option>
            <option value="neaktivni">Neaktivní</option>
            <option value="archiv">Archiv</option>
        </select>
    </div>
    <div class="form-group">
        <label>Schválen</label>
        <input type="checkbox" name="schvalen">
    </div>
    <div class="form-group">
        <label>Celkem darováno</label>
        <input type="text" name="celkem_darovano" placeholder="0,00">
    </div>
    <div class="form-group">
        <label>Poslední dar</label>
        <input type="text" name="posledni_dar" placeholder="0,00">
    </div>
    <div class="form-group">
        <label>Datum posledního daru</label>
        <input type="date" name="datum_posledniho_daru">
    </div>
    <div class="form-group">
        <label>Chce finančně pomáhat</label>
        <input type="checkbox" name="chce_financne_pomahat">
    </div>
    <div class="form-group">
        <label>Motivace</label>
        <textarea name="motivace"></textarea>
    </div>
</div>

<!-- Ostatní -->
<div class="section">
    <h3>🖼️ Foto</h3>
    <div class="form-group">
        <label>Cesta k fotce</label>
        <input type="text" name="foto_path">
    </div>
    <div class="form-group">
        <label>Zobrazit fotku</label>
        <input type="checkbox" name="zobraz_fotku">
    </div>
</div>

<div class="section">
    <h3>🛠️ Role a dovednosti</h3>
    <div class="form-group">
        <label>Oblast působení</label>
        <input type="text" name="oblast_pusobeni">
    </div>
    <div class="form-group">
        <label>Role</label>
        <input type="text" name="role" placeholder="např. postizeny,pecujici">
    </div>
    <div class="form-group">
        <label>Dovednosti</label>
        <input type="text" name="dovednosti" placeholder="např. it_web,komunikace_marketing">
    </div>
    <div class="form-group">
        <label>Dovednosti (text)</label>
        <textarea name="dovednosti_list"></textarea>
    </div>
</div>

<div class="section">
    <h3>🕒 Čas a místo</h3>
    <div class="form-group">
        <label>Oblast</label>
        <input type="text" name="oblast">
    </div>
    <div class="form-group">
        <label>Čas</label>
        <input type="text" name="cas">
    </div>
    <div class="form-group">
        <label>Místo</label>
        <input type="text" name="misto">
    </div>
</div>

<div class="section">
    <h3>🔒 GDPR & Bezpečnost</h3>
    <div class="form-group">
        <label>GDPR souhlas</label>
        <input type="datetime-local" name="gdpr_souhlas">
    </div>
    <div class="form-group">
        <label>Reset token</label>
        <input type="text" name="reset_token">
    </div>
    <div class="form-group">
        <label>Reset token expirace</label>
        <input type="datetime-local" name="reset_token_expires">
    </div>
</div>

<div class="section">
    <h3>📝 Texty</h3>
    <div class="form-group">
        <label>Příběhy</label>
        <textarea name="pribehy"></textarea>
    </div>
    <div class="form-group">
        <label>Poznámka</label>
        <textarea name="poznamka"></textarea>
    </div>
</div>

<button type="submit" name="create" class="btn btn-blue">✅ Vytvořit kontakt</button>

</form>

</body>
</html>