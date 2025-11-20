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

require_once $_SERVER['DOCUMENT_ROOT'] . '/vendor/autoload.php';

class GoogleCalendarCRM {
    private $client;
    private $service;

    public function __construct() {
        $this->client = new Google_Client();
        $this->client->setAuthConfig(dirname($_SERVER['DOCUMENT_ROOT']) . '/../config/google_client_secret.json');
        $this->client->addScope(Google_Service_Calendar::CALENDAR);
        $this->client->setAccessType('offline');

        $tokenPath = dirname($_SERVER['DOCUMENT_ROOT']) . '/../config/google_calendar_token.json';
        if (file_exists($tokenPath)) {
            $accessToken = json_decode(file_get_contents($tokenPath), true);
            $this->client->setAccessToken($accessToken);
        }

        if ($this->client->isAccessTokenExpired()) {
            if ($this->client->getRefreshToken()) {
                $this->client->fetchAccessTokenWithRefreshToken($this->client->getRefreshToken());
                file_put_contents($tokenPath, json_encode($this->client->getAccessToken()));
            } else {
                throw new Exception('Vyžaduje se autorizace – spusť setup_google.php');
            }
        }

        $this->service = new Google_Service_Calendar($this->client);
    }

    public function createEvent($summary, $description, $startDateTime, $endDateTime, $email = null) {
        $event = new Google_Service_Calendar_Event([
            'summary' => $summary,
            'description' => $description,
            'start' => ['dateTime' => $startDateTime, 'timeZone' => 'Europe/Prague'],
            'end' => ['dateTime' => $endDateTime, 'timeZone' => 'Europe/Prague'],
        ]);

        if ($email) {
            $event->setAttendees([new Google_Service_Calendar_EventAttendee(['email' => $email])]);
        }

        $calendarId = 'primary';
        return $this->service->events->insert($calendarId, $event);
    }
}
?>