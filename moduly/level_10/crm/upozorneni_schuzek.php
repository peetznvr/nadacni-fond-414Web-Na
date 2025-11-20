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
require $_SERVER['DOCUMENT_ROOT'] . '/vendor/autoload.php';
require __DIR__ . '/sms_utils.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Načteme SMTP konfiguraci
$mailConfigPath = dirname($_SERVER['DOCUMENT_ROOT']) . '/../config/smtp.php';
if (!file_exists($mailConfigPath)) {
    die("Chyba: smtp.php nenalezen.\n");
}
$mailConfig = require $mailConfigPath;

// Najdeme schůzky na dnešek a zítra
$today = date('Y-m-d 00:00:00');
$tomorrow = date('Y-m-d 00:00:00', strtotime('+1 day'));
$stmt = $pdo->prepare("
    SELECT a.*, c.email, c.telefon, c.jmeno
    FROM crm_akce a
    JOIN crm c ON a.crm_id = c.id
    WHERE a.typ = 'schuzka' 
      AND a.dokonceno = 0 
      AND a.planovane_datum BETWEEN ? AND ?
");
$stmt->execute([$today, $tomorrow]);
$schuzky = $stmt->fetchAll();

if (empty($schuzky)) {
    echo "ℹ️ Žádné schůzky k upozornění.\n";
    exit;
}

foreach ($schuzky as $s) {
    // Odeslání emailu
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = $mailConfig['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $mailConfig['username'];
        $mail->Password   = $mailConfig['password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $mailConfig['port'];

        $mail->setFrom($mailConfig['from_email'], $mailConfig['from_name']);
        $mail->addAddress($s['email'], $s['jmeno']);
        $mail->isHTML(false);
        $mail->Subject = "Upozornění: Schůzka " . $s['planovane_datum'];
        $mail->Body    = "Dobrý den,\n\nupozorňujeme Vás, že máte naplánovanou schůzku:\n\n" .
                         "Popis: " . $s['popis'] . "\n" .
                         "Datum: " . $s['planovane_datum'] . "\n\n" .
                         "S pozdravem,\nCRM systém";

        if ($mail->send()) {
            echo "✅ Email odeslán pro {$s['jmeno']} ({$s['email']})\n";
        } else {
            echo "❌ Chyba emailu pro {$s['jmeno']}: " . $mail->ErrorInfo . "\n";
        }

    } catch (Exception $e) {
        echo "❌ Chyba emailu: " . $mail->ErrorInfo . "\n";
    }

    // Odeslání SMS
    if (!empty($s['telefon'])) {
        $sms_zprava = "Schůzka dnes: " . substr($s['popis'], 0, 50) . "...";
        if (odesli_sms($s['telefon'], $sms_zprava)) {
            echo "📱 SMS odeslána pro {$s['jmeno']}\n";
        } else {
            echo "❌ SMS selhala pro {$s['jmeno']}\n";
        }
    }
}
?>