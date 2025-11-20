<?php
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) die('Chyba: Neplatné ID.');

// Načteme kontakt
function loadContact($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM uzivatele WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

$k = loadContact($pdo, $id);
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

    // === Datumová pole – spolehlivá logika ===
    $date_fields = ['datum_posledniho_daru']; // DATE
    $datetime_fields = [
        'datum_narozeni', 'gdpr_souhlas', 'posledni_kontakt',
        'datum_vztahu', 'datum_vytvoreni', 'reset_token_expires'
    ]; // DATETIME

    foreach ($date_fields as $field) {
        if (isset($_POST[$field]) && trim($_POST[$field]) !== '') {
            $data[$field] = $_POST[$field]; // YYYY-MM-DD
        } else {
            $data[$field] = null;
        }
    }

    foreach ($datetime_fields as $field) {
        if (isset($_POST[$field]) && trim($_POST[$field]) !== '') {
            $value = $_POST[$field];
            if (strpos($value, 'T') !== false) {
                $data[$field] = str_replace('T', ' ', $value) . ':00';
            } else {
                $data[$field] = $value . ' 00:00:00';
            }
        } else {
            $data[$field] = null;
        }
    }
    // ========================================

    // Čísla
    $data['level'] = (int)($data['level'] ?? 1);
    $data['celkem_darovano'] = str_replace(' ', '', str_replace(',', '.', $data['celkem_darovano'] ?? 0));
    $data['posledni_dar'] = str_replace(' ', '', str_replace(',', '.', $data['posledni_dar'] ?? 0));

    // Heslo – pouze pokud vyplněno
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

        // Znovu načteme data
        $k = loadContact($pdo, $id);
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
        .alert {
            padding: 10px;
            margin: 16px 0;
            border-radius: 4px;
            font-size: 14px;
        }
        .alert-success { background: #285028; }
        .alert-danger { background: #502828; }

        form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            max-width: 1200px;
        }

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
        .form-row input[readonly] {
            background: #444;
        }
        .form-row textarea {
            resize: vertical;
            min-height: 40px;
        }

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

        .photo-container {
            margin: 12px 0;
            text-align: center;
        }
        .photo-container img {
            max-width: 200px;
            max-height: 200px;
            border: 1px solid #444;
            border-radius: 4px;
            object-fit: cover;
            background: #333;
        }
        .photo-container p {
            font-size: 11px;
            color: #888;
            margin: 4px 0;
        }
    </style>
</head>
<body>

<h2>📋 Detail kontaktu (ID: <?= (int)$k['id'] ?>)</h2>
<a href="index.php" class="btn">← Zpět</a>

<?php if ($message): ?><?= $message ?><?php endif; ?>

<form method="POST">

  <!-- Levý sloupec -->
  <div>
    <div class="form-row">
      <label for="id">ID</label>
      <input type="text" id="id" value="<?= (int)$k['id'] ?>" readonly>
    </div>

    <!-- Jméno a příjmení na začátek -->
    <div class="form-row">
      <label for="jmeno">Jméno</label>
      <input type="text" id="jmeno" name="jmeno" value="<?= htmlspecialchars($k['jmeno'] ?? '') ?>" title="Křestní jméno osoby">
    </div>
    <div class="form-row">
      <label for="prijmeni">Příjmení</label>
      <input type="text" id="prijmeni" name="prijmeni" value="<?= htmlspecialchars($k['prijmeni'] ?? '') ?>" title="Příjmení osoby">
    </div>

    <!-- Fotka hned pod jménem -->
    <div class="photo-container">
      <?php if (!empty($k['foto_path'])): ?>
        <img src="/<?= htmlspecialchars($k['foto_path']) ?>" alt="Fotka kontaktu" title="Fotka kontaktu">
        <p>Fotka: <?= htmlspecialchars(basename($k['foto_path'])) ?></p>
      <?php else: ?>
        <p style="color:#888;">Fotka není nastavena</p>
      <?php endif; ?>
    </div>

    <!-- Zbytek polí -->
    <div class="form-row">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="<?= htmlspecialchars($k['email'] ?? '') ?>" title="Kontaktní emailová adresa">
    </div>
    <div class="form-row">
      <label for="telefon">Telefon</label>
      <input type="text" id="telefon" name="telefon" value="<?= htmlspecialchars($k['telefon'] ?? '') ?>" title="Telefonní číslo (včetně předvolby)">
    </div>
    <div class="form-row">
      <label for="adresa_ulice">Ulice</label>
      <input type="text" id="adresa_ulice" name="adresa_ulice" value="<?= htmlspecialchars($k['adresa_ulice'] ?? '') ?>" title="Ulice a číslo popisné">
    </div>
    <div class="form-row">
      <label for="adresa_mesto">Město</label>
      <input type="text" id="adresa_mesto" name="adresa_mesto" value="<?= htmlspecialchars($k['adresa_mesto'] ?? '') ?>" title="Město bydliště">
    </div>
    <div class="form-row">
      <label for="adresa_psc">PSČ</label>
      <input type="text" id="adresa_psc" name="adresa_psc" value="<?= htmlspecialchars($k['adresa_psc'] ?? '') ?>" title="Poštovní směrovací číslo">
    </div>
    <div class="form-row">
      <label for="adresa_stat">Stát</label>
      <input type="text" id="adresa_stat" name="adresa_stat" value="<?= htmlspecialchars($k['adresa_stat'] ?? '') ?>" title="Země bydliště (např. ČR)">
    </div>
    <div class="form-row">
      <label for="pohlavi">Pohlaví</label>
      <select id="pohlavi" name="pohlavi" title="Pohlaví osoby">
        <option value=""></option>
        <option value="muž" <?= $k['pohlavi'] === 'muž' ? 'selected' : '' ?>>Muž</option>
        <option value="žena" <?= $k['pohlavi'] === 'žena' ? 'selected' : '' ?>>Žena</option>
        <option value="jiné" <?= $k['pohlavi'] === 'jiné' ? 'selected' : '' ?>>Jiné</option>
      </select>
    </div>
    <div class="form-row">
      <label for="datum_narozeni">Datum narození</label>
      <input type="datetime-local" id="datum_narozeni" name="datum_narozeni" value="<?= toLocal($k['datum_narozeni'] ?? '') ?>" title="Datum a čas narození">
    </div>
    <div class="form-row">
      <label for="typ">Typ</label>
      <select id="typ" name="typ" title="Typ záznamu: osoba, firma nebo interní uživatel">
        <option value="">-- Vyberte --</option>
        <option value="osoba" <?= $k['typ'] === 'osoba' ? 'selected' : '' ?>>Osoba</option>
        <option value="firma" <?= $k['typ'] === 'firma' ? 'selected' : '' ?>>Firma</option>
        <option value="interni_uzivatel" <?= $k['typ'] === 'interni_uzivatel' ? 'selected' : '' ?>>Interní uživatel</option>
      </select>
    </div>
    <div class="form-row">
      <label for="vztah_k_nf">Vztah k NF</label>
      <input type="text" id="vztah_k_nf" name="vztah_k_nf" value="<?= htmlspecialchars($k['vztah_k_nf'] ?? '') ?>" title="Popis vztahu k Nadačnímu fondu (např. dárce, dobrovolník)">
    </div>
    <div class="form-row">
      <label for="level">Level</label>
      <input type="number" id="level" name="level" min="1" max="10" value="<?= (int)($k['level'] ?? 1) ?>" title="Úroveň důležitosti nebo zapojení (1–10)">
    </div>
    <div class="form-row">
      <label for="level_popis">Level popis</label>
      <input type="text" id="level_popis" name="level_popis" value="<?= htmlspecialchars($k['level_popis'] ?? '') ?>" title="Textový popis úrovně">
    </div>
    <div class="form-row">
      <label for="stav">Stav</label>
      <select id="stav" name="stav" title="Aktuální stav kontaktu">
        <option value="aktivni" <?= $k['stav'] === 'aktivni' ? 'selected' : '' ?>>Aktivní</option>
        <option value="neaktivni" <?= $k['stav'] === 'neaktivni' ? 'selected' : '' ?>>Neaktivní</option>
        <option value="archiv" <?= $k['stav'] === 'archiv' ? 'selected' : '' ?>>Archiv</option>
      </select>
    </div>
    <div class="form-row">
      <label for="celkem_darovano">Celkem darováno</label>
      <input type="text" id="celkem_darovano" name="celkem_darovano" value="<?= number_format($k['celkem_darovano'] ?? 0, 2, ',', ' ') ?>" title="Celková částka darů v Kč (např. 1 500,00)">
    </div>
    <div class="form-row">
      <label for="posledni_dar">Poslední dar</label>
      <input type="text" id="posledni_dar" name="posledni_dar" value="<?= number_format($k['posledni_dar'] ?? 0, 2, ',', ' ') ?>" title="Částka posledního daru v Kč">
    </div>
    <div class="form-row">
      <label for="datum_posledniho_daru">Datum posledního daru</label>
      <input type="date" id="datum_posledniho_daru" name="datum_posledniho_daru" value="<?= ($k['datum_posledniho_daru'] && $k['datum_posledniho_daru'] !== '0000-00-00') ? substr($k['datum_posledniho_daru'], 0, 10) : '' ?>" title="Datum posledního daru">
    </div>
    <div class="form-row">
      <label for="motivace">Motivace</label>
      <textarea id="motivace" name="motivace" title="Proč chce osoba pomáhat?"><?= htmlspecialchars($k['motivace'] ?? '') ?></textarea>
    </div>
    <div class="form-row">
      <label for="oblast_pusobeni">Oblast působení</label>
      <input type="text" id="oblast_pusobeni" name="oblast_pusobeni" value="<?= htmlspecialchars($k['oblast_pusobeni'] ?? '') ?>" title="Oblast, ve které osoba působí (např. IT, vzdělávání)">
    </div>
    <div class="form-row">
      <label for="datum_vytvoreni">Datum vytvoření</label>
      <input type="datetime-local" id="datum_vytvoreni" name="datum_vytvoreni" value="<?= toLocal($k['datum_vytvoreni'] ?? '') ?>" title="Datum vytvoření záznamu">
    </div>
    <div class="form-row">
      <label for="datum_vztahu">Datum vztahu</label>
      <input type="datetime-local" id="datum_vztahu" name="datum_vztahu" value="<?= toLocal($k['datum_vztahu'] ?? '') ?>" title="Kdy vznikl vztah s NF">
    </div>
    <div class="form-row">
      <label for="posledni_kontakt">Poslední kontakt</label>
      <input type="datetime-local" id="posledni_kontakt" name="posledni_kontakt" value="<?= toLocal($k['posledni_kontakt'] ?? '') ?>" title="Datum a čas poslední komunikace">
    </div>
  </div>

  <!-- Pravý sloupec -->
  <div>
    <div class="form-row">
      <label for="www">WWW</label>
      <input type="url" id="www" name="www" value="<?= htmlspecialchars($k['www'] ?? '') ?>" title="Webová stránka (začíná http:// nebo https://)">
    </div>
    <div class="form-row">
      <label for="heslo">Heslo</label>
      <input type="password" id="heslo" name="heslo" placeholder="Zadejte pro změnu" autocomplete="new-password" value="" title="Zadejte nové heslo (pouze pokud chcete změnit)">
    </div>
    <div class="form-row">
      <label for="nick">Nick</label>
      <input type="text" id="nick" name="nick" value="<?= htmlspecialchars($k['nick'] ?? '') ?>" title="Přezdívka nebo uživatelské jméno">
    </div>
    <div class="form-row">
      <label for="oblast">Oblast</label>
      <input type="text" id="oblast" name="oblast" value="<?= htmlspecialchars($k['oblast'] ?? '') ?>" title="Geografická oblast (např. Hradec Králové)">
    </div>
    <div class="form-row">
      <label for="cas">Čas</label>
      <input type="text" id="cas" name="cas" value="<?= htmlspecialchars($k['cas'] ?? '') ?>" title="Dostupnost v čase (např. pondělí–pátek 9–17)">
    </div>
    <div class="form-row">
      <label for="misto">Místo</label>
      <input type="text" id="misto" name="misto" value="<?= htmlspecialchars($k['misto'] ?? '') ?>" title="Preferované místo setkání nebo působení">
    </div>
    <div class="form-row">
      <label for="role">Role</label>
      <input type="text" id="role" name="role" value="<?= htmlspecialchars($k['role'] ?? '') ?>" placeholder="např. postizeny,pecujici" title="Role v rámci NF (odděleno čárkami)">
    </div>
    <div class="form-row">
      <label for="dovednosti">Dovednosti</label>
      <input type="text" id="dovednosti" name="dovednosti" value="<?= htmlspecialchars($k['dovednosti'] ?? '') ?>" placeholder="např. it_web,komunikace_marketing" title="Klíčová slova dovedností (oddělená čárkami)">
    </div>
    <div class="form-row">
      <label for="dovednosti_list">Dovednosti (text)</label>
      <textarea id="dovednosti_list" name="dovednosti_list" title="Podrobný popis dovedností"><?= htmlspecialchars($k['dovednosti_list'] ?? '') ?></textarea>
    </div>
    <div class="form-row">
      <label for="pribehy">Příběhy</label>
      <textarea id="pribehy" name="pribehy" title="Osobní příběh nebo zkušenost"><?= htmlspecialchars($k['pribehy'] ?? '') ?></textarea>
    </div>
    <div class="form-row">
      <label for="poznamka">Poznámka</label>
      <textarea id="poznamka" name="poznamka" title="Interní poznámka pro tým"><?= htmlspecialchars($k['poznamka'] ?? '') ?></textarea>
    </div>
    <div class="form-row">
      <label for="foto_path">Cesta k fotce</label>
      <input type="text" id="foto_path" name="foto_path" value="<?= htmlspecialchars($k['foto_path'] ?? '') ?>" title="Relativní cesta k obrázku (např. img/foto.jpg)">
    </div>
    <div class="form-row">
      <label for="gdpr_souhlas">GDPR souhlas</label>
      <input type="datetime-local" id="gdpr_souhlas" name="gdpr_souhlas" value="<?= toLocal($k['gdpr_souhlas'] ?? '') ?>" title="Datum a čas udělení souhlasu se zpracováním osobních údajů">
    </div>
    <div class="form-row">
      <label for="reset_token">Reset token</label>
      <input type="text" id="reset_token" name="reset_token" value="<?= htmlspecialchars($k['reset_token'] ?? '') ?>" title="Token pro obnovení hesla">
    </div>
    <div class="form-row">
      <label for="reset_token_expires">Reset token expirace</label>
      <input type="datetime-local" id="reset_token_expires" name="reset_token_expires" value="<?= toLocal($k['reset_token_expires'] ?? '') ?>" title="Datum a čas vypršení platnosti tokenu">
    </div>

    <!-- Checkboxy -->
    <div class="checkbox-row">
      <div class="checkbox-item">
        <input type="checkbox" name="dulezity" id="dulezity" <?= $k['dulezity'] ? 'checked' : '' ?>>
        <label for="dulezity" title="Označit jako důležitý kontakt">Důležitý</label>
      </div>
      <div class="checkbox-item">
        <input type="checkbox" name="zobraz_jmeno" id="zobraz_jmeno" <?= $k['zobraz_jmeno'] ? 'checked' : '' ?>>
        <label for="zobraz_jmeno" title="Zobrazovat jméno veřejně">Zobrazit jméno</label>
      </div>
      <div class="checkbox-item">
        <input type="checkbox" name="schvalen" id="schvalen" <?= $k['schvalen'] ? 'checked' : '' ?>>
        <label for="schvalen" title="Schválený kontakt (např. pro veřejný seznam)">Schválen</label>
      </div>
      <div class="checkbox-item">
        <input type="checkbox" name="zobraz_fotku" id="zobraz_fotku" <?= $k['zobraz_fotku'] ? 'checked' : '' ?>>
        <label for="zobraz_fotku" title="Zobrazovat fotku veřejně">Zobrazit fotku</label>
      </div>
      <div class="checkbox-item">
        <input type="checkbox" name="chce_financne_pomahat" id="chce_financne_pomahat" <?= $k['chce_financne_pomahat'] ? 'checked' : '' ?>>
        <label for="chce_financne_pomahat" title="Osoba vyjádřila zájem o finanční pomoc">Chce pomáhat</label>
      </div>
    </div>
  </div>

  <div class="submit-row">
    <button type="submit" name="save" class="btn-blue">💾 Uložit změny</button>
  </div>

</form>

</body>
</html>