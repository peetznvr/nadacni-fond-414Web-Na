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

$id = (int)($_GET['id'] ?? 0);
if ($id) {
    // Mazání historie a akcí (protože není FOREIGN KEY)
    $pdo->prepare("DELETE FROM crm_interakce WHERE crm_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM crm_akce WHERE crm_id = ?")->execute([$id]);
    // Mazání kontaktu
    $pdo->prepare("DELETE FROM crm WHERE id = ?")->execute([$id]);
}
header('Location: index.php');
exit;
?>