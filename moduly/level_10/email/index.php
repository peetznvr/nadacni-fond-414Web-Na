<?php
/**
 * Název modulu: Mailer – odesílání e-mailů
 * Účel: Univerzální funkce pro odesílání HTML e-mailů přes SMTP
 * Závislosti:
 *   - config.php (obsahující konstanty: SMTP_HOST, SMTP_USERNAME, SMTP_PASSWORD, SMTP_PORT)
 *   - PHPMailer (v adresáři PHPMailer/)
 * Použití:
 *   - send_email('jan@nf414.cz', 'Předmět', '<p>Obsah</p>');
 */

require_once __DIR__ . '/config.php';

// Načtení PHPMailer tříd
require __DIR__ . '/PHPMailer/src/Exception.php';
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Odešle HTML e-mail přes SMTP
 *
 * @param string $to        Cílová e-mailová adresa
 * @param string $subject   Předmět e-mailu (bez řídících znaků)
 * @param string $body      HTML tělo e-mailu
 * @param string $from      Odesílatel (e-mail)
 * @param string $from_name Jméno odesílatele
 * @return bool             true při úspěchu, jinak false
 */
function send_email($to, $subject, $body, $from = 'info@nf414.cz', $from_name = 'Nadační fond 414') {
    // 🔐 Validace e-mailu
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        error_log("Neplatná cílová adresa: " . $to);
        return false;
    }

    // 🔐 Ochrana předmětu a jména před injection
    $subject = preg_replace('/[\r\n]/', '', $subject);
    $from_name = preg_replace('/[\r\n]/', '', $from_name);

    $mail = new PHPMailer(true);
    try {
        // SMTP nastavení
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = PHPMailer::CHARSET_UTF8;

        // Odesílatel a příjemce
        $mail->setFrom($from, $from_name);
        $mail->addAddress($to);

        // Obsah
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body);

        $mail->send();
        error_log("E-mail úspěšně odeslán na: " . $to);
        return true;
    } catch (Exception $e) {
        error_log("Chyba při odesílání e-mailu na " . $to . ": " . $mail->ErrorInfo);
        return false;
    }
}