<?php
/**
 * 📧 Hromadný email – používá SMTP z config.php
 */

require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

// === 1. Načtení PHPMailer ===
$phpmailer_path = $_SERVER['DOCUMENT_ROOT'] . '/PHPMailer/src/PHPMailer.php';
if (!file_exists($phpmailer_path)) {
    die('❌ Chyba: PHPMailer nebyl nalezen v /PHPMailer/src/PHPMailer.php');
}

require $_SERVER['DOCUMENT_ROOT'] . '/PHPMailer/src/PHPMailer.php';
require $_SERVER['DOCUMENT_ROOT'] . '/PHPMailer/src/SMTP.php';
require $_SERVER['DOCUMENT_ROOT'] . '/PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// === 2. Získání ID kontaktů ===
$ids = $_GET['ids'] ?? '';
if (empty($ids)) {
    die('❌ Žádné kontakty nejsou vybrány.');
}

$id_list = explode(',', $ids);
$id_list = array_map('intval', $id_list);
$id_list = array_filter($id_list);

if (empty($id_list)) {
    die('❌ Neplatné ID kontaktů.');
}

// === 3. Načtení kontaktů ===
$placeholders = str_repeat('?,', count($id_list) - 1) . '?';
$stmt = $pdo->prepare("SELECT id, jmeno, prijmeni, firma, email FROM crm WHERE id IN ($placeholders)");
$stmt->execute($id_list);
$kontakty = $stmt->fetchAll();

if (empty($kontakty)) {
    die('❌ Žádné kontakty nebyly nalezeny.');
}

$message = '';

// === 4. Odeslání emailu ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['odeslat'])) {
    $predmet = trim($_POST['predmet'] ?? '');
    $text = trim($_POST['text'] ?? '');

    if (!$predmet || !$text) {
        $message = '<div class="alert alert-danger">Vyplňte předmět a text.</div>';
    } else {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $smtp_host;
            $mail->SMTPAuth   = true;
            $mail->Username   = $smtp_user;
            $mail->Password   = $smtp_pass;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $smtp_port ?? 587;

            // ✅ TOTO JSOU JEDINÉ 2 NOVÉ ŘÁDKY – PRO DIAKRITIKU:
            $mail->CharSet = 'UTF-8';
            $mail->Encoding = 'base64';

            $mail->setFrom('postmaster@nf414.cz', 'CRM Hromadný email');
            $mail->isHTML(true);
            $mail->Subject = $predmet;

            foreach ($kontakty as $k) {
                if (!empty($k['email'])) {
                    $mail->addAddress($k['email']);
                    // Nastavíme název příjemce
                    $name = trim(($k['jmeno'] ?? '') . ' ' . ($k['prijmeni'] ?? '')) ?: $k['firma'] ?? 'Kontakt';
                    $mail->addCustomHeader('X-Recipient', $name);
                }
            }

            $mail->Body = nl2br(htmlspecialchars($text));
            $mail->send();

            $message = '<div class="alert alert-success">✅ Email odeslán na ' . count($kontakty) . ' příjemců.</div>';
        } catch (Exception $e) {
            $message = '<div class="alert alert-danger">❌ Chyba: ' . $mail->ErrorInfo . '</div>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Hromadný email</title>
    <link rel="stylesheet" href="css.css">
</head>
<body>

<h2>📧 Hromadný email</h2>

<?php if ($message): ?>
    <?= $message ?>
<?php endif; ?>

<form method="POST">
    <label>Předmět:</label>
    <input type="text" name="predmet" required style="width:100%; max-width:500px;">

    <label>Text emailu:</label>
    <textarea name="text" rows="10" required style="width:100%; max-width:500px;"></textarea>

    <button type="submit" name="odeslat" class="btn btn-blue">Odeslat hromadně</button>
    <a href="index.php" class="btn btn-purple">Zpět na seznam</a>
</form>

<h3>Kontakty:</h3>
<ul>
<?php foreach ($kontakty as $k): ?>
    <li><?= htmlspecialchars(trim(($k['jmeno'] ?? '') . ' ' . ($k['prijmeni'] ?? '') . ' (' . ($k['firma'] ?? '') . ')')) ?> — <?= htmlspecialchars($k['email']) ?></li>
<?php endforeach; ?>
</ul>

</body>
</html>