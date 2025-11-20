<?php
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

$message = '';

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

    // Datetime pole
    $datetime_fields = ['datum_narozeni', 'gdpr_souhlas', 'posledni_kontakt', 'datum_vztahu', 'datum_vytvoreni', 'reset_token_expires'];
    foreach ($datetime_fields as $field) {
        if (isset($_POST[$field]) && $_POST[$field]) {
            $data[$field] = str_replace('T', ' ', $_POST[$field]) . ':00';
        } else {
            $data[$field] = null;
        }
    }

    $data['datum_posledniho_daru'] = !empty($_POST['datum_posledniho_daru']) ? $_POST['datum_posledniho_daru'] : null;

    // Čísla – zajišťujeme, že prázdné hodnoty se stanou 0
    $data['level'] = (int)($data['level'] ?? 1);

    function normalizeDecimal($value) {
        if ($value === null || trim($value) === '') return '0.00';
        return str_replace(' ', '', str_replace(',', '.', trim($value)));
    }

    $data['celkem_darovano'] = normalizeDecimal($data['celkem_darovano'] ?? '');
    $data['posledni_dar'] = normalizeDecimal($data['posledni_dar'] ?? '');

    // Heslo – pouze pokud je vyplněno
    if (!empty($data['heslo'])) {
        $data['heslo'] = password_hash($data['heslo'], PASSWORD_DEFAULT);
    } else {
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
        $message = '<div class="alert">Chyba: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Nový kontakt</title>
    <style>
        body {
            background: #1e1e1e;
            color: #d4d4d4;
            font-family: Arial, sans-serif;
            padding: 20px;
            margin: 0;
        }
        h2 {
            margin: 0 0 16px 0;
            font-size: 20px;
        }
        .btn {
            padding: 8px 16px;
            background: #2d2d2d;
            color: #d4d4d4;
            border: 1px solid #555;
            text-decoration: none;
            display: inline-block;
            cursor: pointer;
            font-size: 14px;
        }
        .btn-purple {
            background: #6f42c1;
            color: white;
        }
        .alert {
            padding: 10px;
            margin: 16px 0;
            background: #502828;
            border: 1px solid #803030;
            border-radius: 4px;
            font-size: 14px;
        }

        /* Dvou-sloupcový layout */
        form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            max-width: 1200px;
        }

        /* Každý řádek: label vlevo, input vpravo */
        .form-row {
            display: flex;
            align-items: center;
            margin: 4px 0;
        }
        .form-row label {
            width: 140px;
            font-size: 12px;
            color: #aaa;
            font-weight: bold;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .form-row input,
        .form-row select,
        .form-row textarea {
            flex: 1;
            padding: 4px 6px;
            background: #2d2d2d;
            color: #d4d4d4;
            border: 1px solid #444;
            border-radius: 3px;
            font-size: 13px;
            font-family: Arial, sans-serif;
            min-width: 0;
        }
        .form-row textarea {
            resize: vertical;
            min-height: 40px;
        }

        /* Checkboxy vedle sebe */
        .checkbox-row {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 8px;
        }
        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 12px;
        }
        .checkbox-item label {
            margin: 0;
            color: #d4d4d4;
            font-weight: normal;
            white-space: nowrap;
        }

        .submit-row {
            grid-column: 1 / -1;
            text-align: center;
            margin-top: 16px;
        }
        .btn-blue {
            background: #007bff;
            color: white;
            border: none;
            padding: 8px 20px;
            font-weight: bold;
            border-radius: 4px;
            cursor: pointer;
        }
    </style>
</head>
<body>

<h2>➕ Nový kontakt</h2>
<a href="index.php" class="btn btn-purple">← Zpět na seznam</a>

<?php if ($message): ?><?= $message ?><?php endif; ?>

<form method="POST">

  <!-- Levý sloupec -->
  <div>
    <div class="form-row">
      <label for="email">Email *</label>
      <input type="email" id="email" name="email" required>
    </div>
    <div class="form-row">
      <label for="jmeno">Jméno</label>
      <input type="text" id="jmeno" name="jmeno">
    </div>
    <div class="form-row">
      <label for="prijmeni">Příjmení</label>
      <input type="text" id="prijmeni" name="prijmeni">
    </div>
    <div class="form-row">
      <label for="telefon">Telefon</label>
      <input type="text" id="telefon" name="telefon">
    </div>
    <div class="form-row">
      <label for="adresa_ulice">Ulice</label>
      <input type="text" id="adresa_ulice" name="adresa_ulice">
    </div>
    <div class="form-row">
      <label for="adresa_mesto">Město</label>
      <input type="text" id="adresa_mesto" name="adresa_mesto">
    </div>
    <div class="form-row">
      <label for="adresa_psc">PSČ</label>
      <input type="text" id="adresa_psc" name="adresa_psc">
    </div>
    <div class="form-row">
      <label for="adresa_stat">Stát</label>
      <input type="text" id="adresa_stat" name="adresa_stat" value="ČR">
    </div>
    <div class="form-row">
      <label for="pohlavi">Pohlaví</label>
      <select id="pohlavi" name="pohlavi">
        <option value=""></option>
        <option value="muž">Muž</option>
        <option value="žena">Žena</option>
        <option value="jiné">Jiné</option>
      </select>
    </div>
    <div class="form-row">
      <label for="datum_narozeni">Datum narození</label>
      <input type="datetime-local" id="datum_narozeni" name="datum_narozeni">
    </div>
    <div class="form-row">
      <label for="typ">Typ *</label>
      <select id="typ" name="typ" required>
        <option value="">-- Vyberte --</option>
        <option value="osoba">Osoba</option>
        <option value="firma">Firma</option>
        <option value="interni_uzivatel">Interní uživatel</option>
      </select>
    </div>
    <div class="form-row">
      <label for="vztah_k_nf">Vztah k NF</label>
      <input type="text" id="vztah_k_nf" name="vztah_k_nf">
    </div>
    <div class="form-row">
      <label for="level">Level</label>
      <input type="number" id="level" name="level" min="1" max="10" value="1">
    </div>
    <div class="form-row">
      <label for="level_popis">Level popis</label>
      <input type="text" id="level_popis" name="level_popis">
    </div>
    <div class="form-row">
      <label for="stav">Stav</label>
      <select id="stav" name="stav">
        <option value="aktivni">Aktivní</option>
        <option value="neaktivni">Neaktivní</option>
        <option value="archiv">Archiv</option>
      </select>
    </div>
    <div class="form-row">
      <label for="celkem_darovano">Celkem darováno</label>
      <input type="text" id="celkem_darovano" name="celkem_darovano" value="0">
    </div>
    <div class="form-row">
      <label for="posledni_dar">Poslední dar</label>
      <input type="text" id="posledni_dar" name="posledni_dar" value="0">
    </div>
    <div class="form-row">
      <label for="datum_posledniho_daru">Datum posledního daru</label>
      <input type="date" id="datum_posledniho_daru" name="datum_posledniho_daru">
    </div>
    <div class="form-row">
      <label for="motivace">Motivace</label>
      <textarea id="motivace" name="motivace"></textarea>
    </div>
    <div class="form-row">
      <label for="oblast_pusobeni">Oblast působení</label>
      <input type="text" id="oblast_pusobeni" name="oblast_pusobeni">
    </div>
  </div>

  <!-- Pravý sloupec -->
  <div>
    <div class="form-row">
      <label for="www">WWW</label>
      <input type="url" id="www" name="www">
    </div>
    <div class="form-row">
      <label for="nick">Nick</label>
      <input type="text" id="nick" name="nick">
    </div>
    <div class="form-row">
      <label for="heslo">Heslo</label>
      <input type="password" id="heslo" name="heslo" autocomplete="new-password" value="">
    </div>
    <div class="form-row">
      <label for="oblast">Oblast</label>
      <input type="text" id="oblast" name="oblast">
    </div>
    <div class="form-row">
      <label for="cas">Čas</label>
      <input type="text" id="cas" name="cas">
    </div>
    <div class="form-row">
      <label for="misto">Místo</label>
      <input type="text" id="misto" name="misto">
    </div>
    <div class="form-row">
      <label for="role">Role</label>
      <input type="text" id="role" name="role" placeholder="např. postizeny,pecujici">
    </div>
    <div class="form-row">
      <label for="dovednosti">Dovednosti</label>
      <input type="text" id="dovednosti" name="dovednosti" placeholder="např. it_web,komunikace_marketing">
    </div>
    <div class="form-row">
      <label for="dovednosti_list">Dovednosti (text)</label>
      <textarea id="dovednosti_list" name="dovednosti_list"></textarea>
    </div>
    <div class="form-row">
      <label for="pribehy">Příběhy</label>
      <textarea id="pribehy" name="pribehy"></textarea>
    </div>
    <div class="form-row">
      <label for="poznamka">Poznámka</label>
      <textarea id="poznamka" name="poznamka"></textarea>
    </div>
    <div class="form-row">
      <label for="gdpr_souhlas">GDPR souhlas</label>
      <input type="datetime-local" id="gdpr_souhlas" name="gdpr_souhlas">
    </div>
    <div class="form-row">
      <label for="reset_token">Reset token</label>
      <input type="text" id="reset_token" name="reset_token">
    </div>
    <div class="form-row">
      <label for="reset_token_expires">Reset token expirace</label>
      <input type="datetime-local" id="reset_token_expires" name="reset_token_expires">
    </div>

    <!-- Checkboxy -->
    <div class="checkbox-row">
      <div class="checkbox-item">
        <input type="checkbox" name="dulezity" id="dulezity">
        <label for="dulezity">Důležitý</label>
      </div>
      <div class="checkbox-item">
        <input type="checkbox" name="zobraz_jmeno" id="zobraz_jmeno">
        <label for="zobraz_jmeno">Zobrazit jméno</label>
      </div>
      <div class="checkbox-item">
        <input type="checkbox" name="schvalen" id="schvalen">
        <label for="schvalen">Schválen</label>
      </div>
      <div class="checkbox-item">
        <input type="checkbox" name="zobraz_fotku" id="zobraz_fotku">
        <label for="zobraz_fotku">Zobrazit fotku</label>
      </div>
      <div class="checkbox-item">
        <input type="checkbox" name="chce_financne_pomahat" id="chce_financne_pomahat">
        <label for="chce_financne_pomahat">Chce pomáhat</label>
      </div>
    </div>
  </div>

  <div class="submit-row">
    <button type="submit" name="create" class="btn-blue">✅ Vytvořit kontakt</button>
  </div>

</form>

</body>
</html>