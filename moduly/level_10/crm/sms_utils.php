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

function odesli_sms($telefon, $zprava) {
    // Odstraníme vše kromě číslic a +
    $telefon = preg_replace('/[^+\d]/', '', $telefon);
    if (strlen($telefon) < 9) return false;

    // Přidáme +420 pro česká čísla
    if (strpos($telefon, '+') === false) {
        if (substr($telefon, 0, 1) === '0') $telefon = substr($telefon, 1);
        if (substr($telefon, 0, 3) !== '420') $telefon = '420' . $telefon;
        $telefon = '+' . $telefon;
    }

    // Načteme API klíč z bezpečného souboru
    $smsConfigPath = dirname($_SERVER['DOCUMENT_ROOT']) . '/../config/sms.php';
    if (!file_exists($smsConfigPath)) {
        error_log('Chyba: sms.php nenalezen');
        return false;
    }
    $smsConfig = require $smsConfigPath;

    $url = 'https://gate.smsapi.com/api/sms.do';
    $data = [
        'username' => $smsConfig['username'],
        'password' => $smsConfig['password'],
        'to' => $telefon,
        'message' => substr($zprava, 0, 160),
        'encoding' => 'utf-8',
        'format' => 'json'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);
    return isset($result['success']) && $result['success'] == 1;
}
?>