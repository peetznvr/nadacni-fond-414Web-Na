<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
$pdo = null;
$error = '';
$message = '';
try {
    require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';
    if (!($pdo instanceof PDO)) {
        throw new Exception("Chybí platné PDO připojení.");
    }
} catch (Throwable $e) {
    $error = "Došlo k chybě systému: " . $e->getMessage();
}

// Inicializace proměnných pro POST data (pro znovunačtení formuláře)
$post_data = [
    'jmeno' => '', 'prijmeni' => '', 'email' => '', 'pohlavi' => '', 
    'motivace' => '', 'telefon' => '', 
    'dovednosti' => [], 
    'gdpr' => false, 'fotka_path' => '' 
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Načtení POST dat
    $post_data['jmeno'] = trim($_POST['jmeno'] ?? '');
    $post_data['prijmeni'] = trim($_POST['prijmeni'] ?? '');
    $post_data['email'] = trim($_POST['email'] ?? '');
    $heslo = $_POST['heslo'] ?? ''; 
    $post_data['gdpr'] = isset($_POST['gdpr']);
    $post_data['pohlavi'] = $_POST['pohlavi'] ?? '';
    $post_data['dovednosti'] = $_POST['dovednosti'] ?? [];
    $post_data['motivace'] = trim($_POST['motivace'] ?? '');
    $post_data['telefon'] = trim($_POST['telefon'] ?? '');

    // 1. ZÁKLADNÍ VALIDACE
    if (empty($post_data['jmeno'])) {
        $error = "Jméno je povinné.";
    } elseif (empty($post_data['prijmeni'])) {
        $error = "Příjmení je povinné.";
    } elseif (!filter_var($post_data['email'], FILTER_VALIDATE_EMAIL)) {
        $error = "Zadejte platný e-mail.";
    } elseif (strlen($heslo) < 6) {
        $error = "Heslo musí mít alespoň 6 znaků.";
    } elseif (!$post_data['gdpr']) {
        $error = "Souhlas se zpracováním údajů je povinný.";
    } elseif (!in_array($post_data['pohlavi'], ['muz', 'zena'])) {
        $error = "Vyberte pohlaví.";
    } elseif (empty($post_data['motivace'])) {
        $error = "Pole 'Proč se chcete zapojit?' je povinné.";
    } elseif (!isset($_FILES['fotka']) || $_FILES['fotka']['error'] !== UPLOAD_ERR_OK) {
        $error = "Fotografie je povinná.";
    }

    // 2. KONTROLA DATABÁZE
    if (!$error && $pdo) {
        $check = $pdo->prepare("SELECT id FROM uzivatele WHERE email = ?");
        $check->execute([$post_data['email']]);
        if ($check->fetch()) {
            $error = "Tento e-mail je již zaregistrován.";
        }
    }

    // 3. NAHRÁNÍ FOTOGRAFIE
    if (!$error) {
        $file_ext = strtolower(pathinfo($_FILES['fotka']['name'], PATHINFO_EXTENSION));
        if (!in_array($file_ext, ['jpg', 'jpeg', 'png'])) {
            $error = "Povoleny jsou jen JPG/PNG.";
        } else {
            $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/profil/';
            $db_path = '/uploads/profil/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            $safe_email = str_replace('.', '_', strtolower($post_data['email']));
            $new_file_name = preg_replace('/[^a-z0-9_]/', '', $safe_email) . '_' . time() . '.' . $file_ext;
            $target_file = $upload_dir . $new_file_name;
            $post_data['fotka_path'] = $db_path . $new_file_name;
            if (!move_uploaded_file($_FILES['fotka']['tmp_name'], $target_file)) {
                $error = "Chyba při nahrávání fotky.";
            }
        }
    }

    // 4. REGISTRACE DO DATABÁZE
    if (!$error && $pdo) {
        $heslo_hash = password_hash($heslo, PASSWORD_DEFAULT);
        $gdpr_datum = date('Y-m-d H:i:s');
        // Sloučení dovedností a motivace do jednoho sloupce, který existuje (poznamka)
        $dovednosti_text = json_encode($post_data['dovednosti'], JSON_UNESCAPED_UNICODE);
        $poznamka_final = "DOVEDNOSTI: " . $dovednosti_text . "\nMOTIVACE: " . $post_data['motivace'];

        // --- NOVÁ LOGIKA A VÝCHOZÍ HODNOTY ---
        $level = 1; // Nový Srdcař / Level 1

        // VÝCHOZÍ HODNOTY pro neposkytované sloupce
        $ulice = '';
        $mesto = '';
        $psc = '';
        $nulldate = null;
        $null_nebo_prazdny = '';
        $typ = 'osoba';
        $stat = 'Česká republika';
        $vztah = '';
        $datum_narozeni = $nulldate;
        $cas = '';
        $misto = '';
        $reset_token = $null_nebo_prazdny;
        $reset_token_expires = $nulldate;

        try {
            $stmt = $pdo->prepare("
                INSERT INTO uzivatele (
                    email, heslo, jmeno, prijmeni, pohlavi, foto_path, telefon, 
                    gdpr, level, poznamka, date,
                    ulice, mesto, psc, stat, typ, vztah, datum_narozeni, 
                    cas, misto, reset_token, reset_token_expires 
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, 
                    ?, ?, ?, NOW(), 
                    ?, ?, ?, ?, ?, ?, ?, 
                    ?, ?, ?, ?
                )
            ");
            // POČET PROMĚNNÝCH: 20
            $stmt->execute([
                // 1. Pole z formuláře (7 hodnot)
                $post_data['email'], $heslo_hash, $post_data['jmeno'], $post_data['prijmeni'], $post_data['pohlavi'], 
                $post_data['fotka_path'], $post_data['telefon'], 
                // 2. GDPR, Level a Poznámka (3 hodnoty)
                $gdpr_datum, // Datum souhlasu s GDPR
                $level, 
                $poznamka_final,
                // 3. Adresní a typové info (7 hodnot)
                $ulice, $mesto, $psc, $stat, $typ, $vztah, $datum_narozeni,
                // 4. Místo, Cas, Tokeny (4 hodnoty)
                $cas, $misto, $reset_token, $reset_token_expires 
            ]);
            $message = "Registrace proběhla úspěšně! Nyní se můžete přihlásit.";
            header('Location: /moduly/system/prihlaseni/?msg=' . urlencode($message)); 
            exit;
        } catch (PDOException $e) {
            $error = "Chyba při registraci do databáze. Zkuste to prosím znovu. Detaily: " . $e->getMessage();
        }
    }
} else {
    // Načtení dat pro formulář (při prvním zobrazení)
    $post_data = array_merge($post_data, $_POST); 
}

$dovednosti_možnosti = [
    'texty' => 'Psaní textů',
    'marketing' => 'Marketing / Sociální sítě',
    'preklady' => 'Překlady',
    'pravni' => 'Právní / Ekonomická konzultace',
    'fyzicka' => 'Fyzická pomoc / Logistika',
    'jina' => 'Jiná profese / dovednost'
];
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Registrace</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f5f5f5; }
        .container { max-width: 700px; margin: 0 auto; background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        h1 { color: #e74c3c; text-align: center; margin-bottom: 25px; }
        .error { background: #f8d7da; padding: 10px; margin: 10px 0; color: #721c24; border-left: 4px solid #e3342f; }
        .section { margin: 20px 0; padding-bottom: 15px; border-bottom: 1px dashed #eee; }
        label { display: block; margin-top: 12px; font-weight: bold; }
        .radio-group label, .checkbox-group label {
            font-weight: normal; display: inline-block; margin-right: 15px;
        }
        input[type="text"], input[type="email"], input[type="password"], input[type="tel"], textarea, input[type="file"] {
            width: 100%; padding: 8px; margin-top: 5px; box-sizing: border-box;
        }
        #extra-profil { margin-top: 20px; padding: 20px; background: #fafafa; border-radius: 8px; }
        button {
            margin-top: 20px; padding: 12px 20px; background: #e74c3c; color: white;
            border: none; cursor: pointer; border-radius: 6px; font-weight: bold; width: 100%;
        }
        button:hover { background: #c0392b; }
        .petr-quote { text-align: center; margin: 15px 0; font-style: italic; color: #555; }
        .petr-quote img { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; margin-bottom: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Registrace</h1>
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <form method="POST" enctype="multipart/form-data">
            <div class="section">
                <label for="jmeno">Jméno *</label>
                <input type="text" id="jmeno" name="jmeno" value="<?= htmlspecialchars($post_data['jmeno'], ENT_QUOTES, 'UTF-8') ?>" required>
                <label for="prijmeni">Příjmení *</label>
                <input type="text" id="prijmeni" name="prijmeni" value="<?= htmlspecialchars($post_data['prijmeni'], ENT_QUOTES, 'UTF-8') ?>" required>
                <label for="email">E-mail *</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($post_data['email'], ENT_QUOTES, 'UTF-8') ?>" required>
                <label for="heslo">Heslo * (min. 6 znaků)</label>
                <input type="password" id="heslo" name="heslo" required>
            </div>
            <div class="section" id="extra-profil">
                <div class="petr-quote">
                    <img src="/fotky/petr_zeman.jpg" alt="Petr Zeman">
                    <div>„Děkuji, že chcete být součástí naší komunity!“ – Petr Zeman</div>
                </div>
                <label>Pohlaví *</label>
                <div class="radio-group">
                    <label><input type="radio" name="pohlavi" value="muz" <?= ($post_data['pohlavi'] === 'muz') ? 'checked' : '' ?> required> Muž</label>
                    <label><input type="radio" name="pohlavi" value="zena" <?= ($post_data['pohlavi'] === 'zena') ? 'checked' : '' ?> required> Žena</label>
                </div>
                <label for="fotka">Fotografie (.jpg, .png) *</label>
                <input type="file" id="fotka" name="fotka" accept=".jpg,.jpeg,.png" required>
                <label>Druh pomoci / Dovednosti</label>
                <?php foreach ($dovednosti_možnosti as $klic => $nazev): ?>
                    <div>
                        <label>
                            <input type="checkbox" name="dovednosti[]" value="<?= htmlspecialchars($klic, ENT_QUOTES, 'UTF-8') ?>" <?= in_array($klic, $post_data['dovednosti']) ? 'checked' : '' ?>>
                            <?= htmlspecialchars($nazev, ENT_QUOTES, 'UTF-8') ?>
                        </label>
                    </div>
                <?php endforeach; ?>
                <label for="motivace">Proč se chcete zapojit? *</label>
                <textarea id="motivace" name="motivace" rows="3" required><?= htmlspecialchars($post_data['motivace'], ENT_QUOTES, 'UTF-8') ?></textarea>
                <label for="telefon">Telefonní kontakt</label>
                <input type="tel" id="telefon" name="telefon" value="<?= htmlspecialchars($post_data['telefon'], ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="section">
                <label class="checkbox-group">
                    <input type="checkbox" name="gdpr" <?= $post_data['gdpr'] ? 'checked' : '' ?> required>
                    Souhlasím se zpracováním mých osobních údajů podle <a href="/gdpr/" target="_blank">zásad ochrany osobních údajů</a>.
                </label>
            </div>
            <button type="submit">Registrovat se</button>
        </form>
    </div>
</body>
</html>