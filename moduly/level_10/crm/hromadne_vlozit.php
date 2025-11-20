<?php
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vlozit'])) {
    $raw = trim($_POST['data'] ?? '');
    if (!$raw) {
        $message = '<div class="alert alert-danger">Žádná data k vložení.</div>';
    } else {
        $lines = explode("\n", $raw);
        $pocet = 0;
        foreach ($lines as $line) {
            $line = trim($line);
            if (!$line) continue;
            
            // Rozdělíme podle tabulátoru nebo více mezer
            if (strpos($line, "\t") !== false) {
                $cols = array_map('trim', explode("\t", $line));
            } else {
                // Pokus o rozdělení podle 2+ mezer
                $cols = preg_split('/\s{2,}/', $line, -1, PREG_SPLIT_NO_EMPTY);
            }

            // Očekáváme alespoň jméno nebo email
            if (empty($cols)) continue;

            // Přiřazení sloupců (upravte podle potřeby)
            $jmeno = $cols[0] ?? '';
            $prijmeni = '';
            $firma = '';
            $telefon = '';
            $email = '';
            $www = '';
            $mesto = '';
            $poznamka = '';

            // Heuristika: pokud obsahuje @ → email
            foreach ($cols as $col) {
                if (strpos($col, '@') !== false) {
                    $email = $col;
                } elseif (preg_match('/\d{3}\s?\d{3}\s?\d{3}/', $col)) {
                    $telefon = preg_replace('/\D/', '', $col);
                } elseif (strpos($col, 'www.') !== false || strpos($col, '.cz') !== false) {
                    $www = $col;
                } elseif (strpos($col, 'Hradec') !== false || strlen($col) < 30) {
                    $mesto = $col;
                } else {
                    // Zbytek do poznámky
                    $poznamka .= $col . ' ';
                }
            }

            // Rozdělení jména a příjmení
            $jmena = explode(' ', $jmeno, 2);
            $jmeno_final = $jmena[0];
            $prijmeni_final = $jmena[1] ?? '';

            // Určení typu
            $typ = 'osoba';
            if (strpos(strtolower($jmeno_final), 'www') !== false || strpos($jmeno_final, '@') !== false) {
                $typ = 'firma';
            }

            try {
                $stmt = $pdo->prepare("
                    INSERT INTO uzivatele (
                        jmeno, prijmeni, firma, telefon, email, www, adresa_mesto, poznamka,
                        typ, stav, level, created_at, datum_registrace
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'aktivni', 1, NOW(), NOW())
                ");
                $stmt->execute([
                    $jmeno_final,
                    $prijmeni_final,
                    $firma,
                    $telefon,
                    $email,
                    $www,
                    $mesto,
                    trim($poznamka)
                ]);
                $pocet++;
            } catch (Exception $e) {
                // Ignorujeme chyby u jednotlivých řádků
            }
        }
        $message = "<div class='alert alert-success'>Vloženo $pocet kontaktů.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Hromadné vložení kontaktů</title>
    <style>
        body { background:#1e1e1e; color:#d4d4d4; font-family:Arial, sans-serif; padding:20px; }
        .btn { padding:6px 12px; background:#2d2d2d; color:#d4d4d4; border:1px solid #555; text-decoration:none; display:inline-block; margin:0 4px 4px 0; }
        .btn-green { background:#28a745; color:white; }
        .alert { padding:10px; margin:15px 0; border-radius:4px; }
        .alert-success { background:#285028; }
        .alert-danger { background:#502828; }
        textarea { width:100%; height:300px; background:#333; color:#fff; border:1px solid #555; padding:8px; }
    </style>
</head>
<body>

<h2>📥 Hromadné vložení kontaktů</h2>
<a href="index.php" class="btn">← Zpět</a>

<p>Vložte data ve formátu: <strong>jméno [tab] firma [tab] telefon [tab] email [tab] www [tab] město [tab] poznámka</strong><br>
Nebo prostě vložte text z Excelu (používá tabulátory).</p>

<?php if ($message): ?><?= $message ?><?php endif; ?>

<form method="POST">
    <textarea name="data" placeholder="Vložte sem data (např. z Excelu)"><?= htmlspecialchars($_POST['data'] ?? '') ?></textarea>
    <br><br>
    <button type="submit" name="vlozit" class="btn btn-green">✅ Vložit kontakty</button>
</form>

</body>
</html>