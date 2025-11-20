<?php
/**
 * 📌 CRM – Systém pro správu kontaktů a interakcí
 *
 * 🔧 Funkce:
 * - Vyhledávání a stránkování kontaktů
 * - Historie interakcí (volání, emaily)
 * - Kalendář schůzek s plánováním
 * - Hromadný email přes PHPMailer (s náhledem a přílohami)
 * - Export do csv.csv
 * - Automatické notifikace:
 *     • Email při blížící se akci
 *     • SMS přes Forpsi SMS Gate
 *     • Google Calendar integrace
 * - Permanentní dark theme (css.css)
 *
 * 📁 Závislosti:
 * - Composer: phpmailer/phpmailer, google/apiclient
 * - Konfigurace mimo webroot: smtp.php, sms.php, google_client_secret.json
 *
 * © 2025 Tvůj projekt
 */

require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $typ = trim($_POST['typ'] ?? '');
    $jmeno = trim($_POST['jmeno'] ?? '');
    $prijmeni = trim($_POST['prijmeni'] ?? '');
    $firma = trim($_POST['firma'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefon = trim($_POST['telefon'] ?? '');
    $poznamka = trim($_POST['poznamka'] ?? '');
    $zdroj = trim($_POST['zdroj'] ?? 'manualni');
    $dulezity = !empty($_POST['dulezity']) ? 1 : 0;
    $vlastnik_id = 0;

    if (!$typ || !$jmeno) {
        $message = '<div class="alert alert-danger">Vyplňte typ a jméno.</div>';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO crm (typ, jmeno, prijmeni, firma, email, telefon, poznamka, zdroj, dulezity, uzivatel_id, vlastnik_id, vytvoreno)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, NOW())
            ");
            $stmt->execute([$typ, $jmeno, $prijmeni, $firma, $email, $telefon, $poznamka, $zdroj, $dulezity, $vlastnik_id]);
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Chyba: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Přidat kontakt – CRM</title>
    <link rel="stylesheet" href="css.css">
</head>
<body>

<h2>➕ Přidat nový kontakt</h2>

<a href="index.php">← Zpět na seznam</a>

<?php if ($message): ?>
    <?= $message ?>
<?php endif; ?>

<form method="POST">
    <label>Typ kontaktu:</label>
    <select name="typ" required>
        <option value="">-- Vyberte --</option>
        <option value="osoba">Osoba</option>
        <option value="firma">Firma</option>
        <option value="interni_uzivatel">Interní uživatel</option>
    </select>

    <label>Jméno:</label>
    <input type="text" name="jmeno" required>

    <label>Příjmení:</label>
    <input type="text" name="prijmeni">

    <label>Firma (pro typ „Firma“):</label>
    <input type="text" name="firma">

    <label>Email:</label>
    <input type="email" name="email">

    <label>Telefon:</label>
    <input type="text" name="telefon">

    <label>Zdroj:</label>
    <input type="text" name="zdroj" value="manualni">

    <label>Poznámka:</label>
    <textarea name="poznamka" rows="4"></textarea>

    <label><input type="checkbox" name="dulezity" value="1"> Důležitý kontakt</label>

    <button type="submit">Uložit kontakt</button>
</form>

</body>
</html>