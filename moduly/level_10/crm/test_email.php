<?php
/**
 * 📧 Testovací email – s opravou diakritiky (UTF-8)
 */

require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

// === Načtení PHPMailer ze složky /PHPMailer/ ===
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

// === Ověření SMTP nastavení ===
if (empty($smtp_host) || empty($smtp_user) || empty($smtp_pass)) {
    die('❌ Chyba: SMTP není správně nastaveno v /config/smtp.php');
}

$mail = new PHPMailer(true);

try {
    // SMTP nastavení
    $mail->isSMTP();
    $mail->Host       = $smtp_host;
    $mail->SMTPAuth   = true;
    $mail->Username   = $smtp_user;
    $mail->Password   = $smtp_pass;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = $smtp_port ?? 587;

    // ⭐️ DŮLEŽITÉ: Nastavení UTF-8 pro diakritiku!
    $mail->CharSet = 'UTF-8';
    $mail->Encoding = 'base64'; // Lepší pro diakritiku

    // Odesílatel a příjemce
    $mail->setFrom('postmaster@nf414.cz', 'CRM Test');
    $mail->addAddress('tvuj@email.cz'); // 👈 ZMĚŇ NA SVŮJ EMAIL!

    // Obsah emailu – UTF-8
    $mail->isHTML(true);
    $mail->Subject = '✅ Test emailu z CRM – ČR, ěščřžýáíé';
    $mail->Body    = '<p>Toto je testovací email z tvého CRM systému.</p><p>Diakritika: <strong>ČR, ěščřžýáíé</strong></p>';

    $mail->send();
    echo "<h2 style='color:#28a745;'>✅ Email byl úspěšně odeslán!</h2>";
    echo "<p>Zkontroluj svou schránku (i SPAM).</p>";
} catch (Exception $e) {
    echo "<h2 style='color:#dc3545;'>❌ Chyba při odesílání emailu:</h2>";
    echo "<pre>" . htmlspecialchars($mail->ErrorInfo) . "</pre>";
}
?>