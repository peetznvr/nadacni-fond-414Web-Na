<?php
/**
 * 🛎️ Notifikace: Email + SMS + Google Calendar
 * Spusť: php notifikace.php
 */

require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

// === 1. Načtení závislostí ===
require_once $_SERVER['DOCUMENT_ROOT'] . '/../vendor/autoload.php'; // PHPMailer, Google
require $_SERVER['DOCUMENT_ROOT'] . '/../smtp.php'; // $smtp_host, $smtp_user, $smtp_pass
require $_SERVER['DOCUMENT_ROOT'] . '/../sms.php';   // $sms_token, $sms_sender

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use Google\Client;
use Google\Service\Calendar;

// === 2. Email notifikace (24h před akcí) ===
$akce_email = $pdo->query("
    SELECT a.*, c.jmeno, c.prijmeni, c.email, c.telefon
    FROM crm_akce a
    JOIN crm c ON a.crm_id = c.id
    WHERE a.dokonceno = 0 
      AND a.planovane_datum BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 24 HOUR)
      AND a.notifikovano_email = 0
")->fetchAll();

foreach ($akce_email as $a) {
    if (!empty($a['email'])) {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $smtp_host;
            $mail->SMTPAuth = true;
            $mail->Username = $smtp_user;
            $mail->Password = $smtp_pass;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->setFrom('crm@tvojedomena.cz', 'CRM Notifikace');
            $mail->addAddress($a['email']);
            $mail->isHTML(true);
            $mail->Subject = 'Připomínka: ' . $a['typ'];
            $mail->Body = "
                <h3>Připomínka akce</h3>
                <p><strong>{$a['typ']}</strong> se blíží:</p>
                <p>Datum: " . date('d.m.Y H:i', strtotime($a['planovane_datum'])) . "</p>
                <p>Popis: " . htmlspecialchars($a['popis']) . "</p>
                <p><a href='http://nf414.cz/moduly/level_10/crm/detail.php?id={$a['crm_id']}'>Otevřít detail</a></p>
            ";
            $mail->send();
            $pdo->prepare("UPDATE crm_akce SET notifikovano_email = 1 WHERE id = ?")->execute([$a['id']]);
        } catch (Exception $e) {
            error_log("Email chyba pro akci {$a['id']}: " . $mail->ErrorInfo);
        }
    }
}

// === 3. SMS notifikace (1h před akcí) ===
$akce_sms = $pdo->query("
    SELECT a.*, c.telefon
    FROM crm_akce a
    JOIN crm c ON a.crm_id = c.id
    WHERE a.dokonceno = 0 
      AND a.planovane_datum BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 1 HOUR)
      AND a.notifikovano_sms = 0
      AND c.telefon IS NOT NULL AND c.telefon != ''
")->fetchAll();

foreach ($akce_sms as $a) {
    $tel = preg_replace('/[^0-9+]/', '', $a['telefon']);
    if (strlen($tel) == 9) $tel = '+420' . $tel;

    $data = [
        'to' => [$tel],
        'text' => "CRM: {$a['typ']} v " . date('H:i', strtotime($a['planovane_datum'])) . ". " . substr($a['popis'], 0, 50) . '...'
    ];

    $ch = curl_init('https://sms-gate.forpsi.com/api/v1/sms');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $sms_token,
        'Content-Type: application/json'
    ]);
    $response = curl_exec($ch);
    curl_close($ch);

    if (strpos($response, '"status":"ok"') !== false) {
        $pdo->prepare("UPDATE crm_akce SET notifikovano_sms = 1 WHERE id = ?")->execute([$a['id']]);
    } else {
        error_log("SMS chyba pro akci {$a['id']}: $response");
    }
}

// === 4. Google Calendar synchronizace ===
$client = new Client();
$client->setAuthConfig($_SERVER['DOCUMENT_ROOT'] . '/../google_client_secret.json');
$client->setScopes([Calendar::CALENDAR]);
$client->setAccessType('offline');

// Pokud nemáš access token, musíš projít OAuth (jednorázově)
// Pro zjednodušení předpokládáme, že máš uložený token v souboru
$tokenPath = $_SERVER['DOCUMENT_ROOT'] . '/../google_token.json';
if (file_exists($tokenPath)) {
    $client->setAccessToken(json_decode(file_get_contents($tokenPath), true));
}

if ($client->isAccessTokenExpired()) {
    // Obnov token (vyžaduje manuální krok poprvé)
    exit('Google token vypršel – obnov jej přes OAuth.');
}

$service = new Calendar($client);

// Přidej nové akce do kalendáře
$akce_gc = $pdo->query("
    SELECT a.*, c.jmeno, c.prijmeni, c.firma, c.email
    FROM crm_akce a
    JOIN crm c ON a.crm_id = c.id
    WHERE a.dokonceno = 0 
      AND a.vytvoreno >= DATE_SUB(NOW(), INTERVAL 1 DAY)
      AND a.google_event_id IS NULL
")->fetchAll();

foreach ($akce_gc as $a) {
    $event = new Google\Service\Calendar\Event([
        'summary' => $a['typ'] . ' - ' . ($a['firma'] ?? trim($a['jmeno'] . ' ' . ($a['prijmeni'] ?? ''))),
        'description' => $a['popis'],
        'start' => ['dateTime' => date('c', strtotime($a['planovane_datum'])), 'timeZone' => 'Europe/Prague'],
        'end' => ['dateTime' => date('c', strtotime($a['planovane_datum'] . ' +1 hour')), 'timeZone' => 'Europe/Prague'],
        'attendees' => !empty($a['email']) ? [['email' => $a['email']]] : []
    ]);

    try {
        $event = $service->events->insert('primary', $event);
        $pdo->prepare("UPDATE crm_akce SET google_event_id = ? WHERE id = ?")->execute([$event->id, $a['id']]);
    } catch (Exception $e) {
        error_log("Google Calendar chyba: " . $e->getMessage());
    }
}

echo "✅ Notifikace odeslány.\n";
?>