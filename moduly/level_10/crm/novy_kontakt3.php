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

        form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            max-width: 1200px;
        }

        .form-group {
            margin: 6px 0;
            display: flex;
            flex-direction: column;
        }
        .form-group label {
            font-size: 11px;
            color: #aaa;
            margin-bottom: 3px;
            font-weight: bold;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 5px 6px;
            background: #2d2d2d;
            color: #d4d4d4;
            border: 1px solid #444;
            border-radius: 3px;
            font-size: 13px;
            font-family: Arial, sans-serif;
        }
        .form-group textarea {
            min-height: 50px;
            resize: vertical;
        }

        .checkbox-row {
            display: flex;
            gap: 16px;
            align-items: center;
            flex-wrap: wrap;
            margin: 12px 0;
        }
        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .checkbox-item label {
            margin: 0;
            font-size: 12px;
        }

        .submit-row {
            grid-column: 1 / -1;
            text-align: center;
            margin-top: 12px;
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
    <div class="form-group">
      <label>Email *</label>
      <input type="email" name="email" required>
    </div>
    <div class="form-group">
      <label>Jméno</label>
      <input type="text" name="jmeno">
    </div>
    <div class="form-group">
      <label>Příjmení</label>
      <input type="text" name="prijmeni">
    </div>
    <div class="form-group">
      <label>Telefon</label>
      <input type="text" name="telefon">
    </div>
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
      <label>Celkem darováno</label>
      <input type="text" name="celkem_darovano" value="0">
    </div>
    <div class="form-group">
      <label>Poslední dar</label>
      <input type="text" name="posledni_dar" value="0">
    </div>
    <div class="form-group">
      <label>Datum posledního daru</label>
      <input type="date" name="datum_posledniho_daru">
    </div>
    <div class="form-group">
      <label>Motivace</label>
      <textarea name="motivace"></textarea>
    </div>
    <div class="form-group">
      <label>Oblast působení</label>
      <input type="text" name="oblast_pusobeni">
    </div>
  </div>

  <!-- Pravý sloupec -->
  <div>
    <div class="form-group">
      <label>WWW</label>
      <input type="url" name="www">
    </div>
    <div class="form-group">
      <label>Nick</label>
      <input type="text" name="nick">
    </div>
    <div class="form-group">
      <label>Heslo</label>
      <input type="password" name="heslo">
    </div>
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
    <div class="form-group">
      <label>Příběhy</label>
      <textarea name="pribehy"></textarea>
    </div>
    <div class="form-group">
      <label>Poznámka</label>
      <textarea name="poznamka"></textarea>
    </div>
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

    <!-- Checkboxy – pohromadě na konci -->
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