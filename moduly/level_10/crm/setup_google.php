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

require $_SERVER['DOCUMENT_ROOT'] . '/vendor/autoload.php';

$client = new Google_Client();
$client->setAuthConfig(dirname($_SERVER['DOCUMENT_ROOT']) . '/../config/google_client_secret.json');
$client->addScope(Google_Service_Calendar::CALENDAR);
$client->setRedirectUri('https://' . $_SERVER['HTTP_HOST'] . '/moduly/level_10/crm/setup_google.php');
$client->setAccessType('offline');

if (!isset($_GET['code'])) {
    $authUrl = $client->createAuthUrl();
    header('Location: ' . $authUrl);
    exit;
} else {
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    file_put_contents(dirname($_SERVER['DOCUMENT_ROOT']) . '/../config/google_calendar_token.json', json_encode($token));
    echo "<pre style='background:#1e1e1e; color:#d4d4d4; font-family:Consolas; padding:10px;'>";
    echo "✅ Google Calendar autorizován!\n";
    echo "➡️ Můžeš nyní používat integraci s Google Calendar.\n";
    echo "🔒 Můžeš smazat tento soubor.\n";
    echo "</pre>";
}
?>