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

$stmt = $pdo->query("
    SELECT 
        typ, jmeno, prijmeni, firma, email, telefon, poznamka, zdroj, dulezity, vytvoreno
    FROM crm 
    ORDER BY vytvoreno DESC
");

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="csv.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, [
    'Typ', 'Jméno', 'Příjmení', 'Firma', 'Email', 'Telefon', 'Poznámka', 'Zdroj', 'Důležitý', 'Vytvořeno'
], ';');

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, $row, ';');
}

fclose($output);
exit;
?>