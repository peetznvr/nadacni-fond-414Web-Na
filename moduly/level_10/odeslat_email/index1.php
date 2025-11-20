<?php
/**
 * Název modulu: Komunikační systém – rozesílání zpráv (Dark Theme)
 * Účel: Interní nástroj pro rozesílání zpráv vybraným uživatelům podle levelu (1–11) přes e-mail.
 * Přístup pouze pro: Level 10!!!
 * Závislosti:
 *   /config/config.php (DB připojení, SMTP nastavení)
 *   /css.css (CSS styl)
 *   PHPMailer knihovna (v /PHPMailer/src/)
 *   Google Analytics (G0Y540HBY5B)
 * Použití:
 *   Samostatně: přímo v prohlížeči
 *   Jako modul: define('MODUL', true); include '...';
 */

// Zajištění bezpečného přístupu
session_start();

// Načtení konfigurace
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

// Kontrola přihlášení
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    session_destroy();
    header('Location: /system/login/');
    exit;
}

// Kontrola schválení profilu
if (!isset($_SESSION['stav']) || $_SESSION['stav'] !== 'aktivni') {
    header('Location: /system/cekani/');
    exit;
}

// Kontrola úrovně přístupu – pouze Level 10
if (!isset($_SESSION['level']) || $_SESSION['level'] != 10) {
    header('Location: /profil/');
    exit;
}

// Načtení uživatelského profilu z DB (pro kontrolu existence)
$stmt = $pdo->prepare("SELECT id, jmeno, level FROM uzivatele WHERE id = ? AND stav = 'aktivni'");
$stmt->execute([$_SESSION['user_id']]);
$profil = $stmt->fetch();

if (!$profil) {
    session_destroy();
    header('Location: /system/login/');
    exit;
}

// Funkce pro bezpečný výstup
function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// Detekce, zda běží jako samostatná stránka
$standalone = !defined('MODUL');

// --- 🔥 HLAVNÍ LOGIKA ODESÍLÁNÍ EMAILŮ ---
$message_sent = false;
$error = '';
$odeslano_pocet = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    // Získej data z formuláře
    $level_od = (int)($_POST['level_od'] ?? 0);
    $level_do = (int)($_POST['level_do'] ?? 0);
    $kanaly = $_POST['kanal'] ?? []; // Např. ['email', 'sms']
    $predmet = trim($_POST['predmet'] ?? '');
    $zprava = trim($_POST['zprava'] ?? '');

    // Ověř vstupní data (validace)
    if ($level_od < 1 || $level_do > 11 || $level_od > $level_do || empty($predmet) || empty($zprava)) {
        $error = "Neplatný vstup: Prosím zkontrolujte vyplněné údaje.";
    } else {
        try {
            // Načti uživatele z DB (pouze ti, co mají email)
            $stmt = $pdo->prepare("
                SELECT id, jmeno, email
                FROM uzivatele 
                WHERE level BETWEEN ? AND ? AND stav = 'aktivni' AND email IS NOT NULL AND email != ''
            ");
            $stmt->execute([$level_od, $level_do]);
            $uzivatele = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($uzivatele)) {
                $error = "Nenalezeni žádní uživatelé odpovídající výběru.";
            } else {
                $odeslano_pocet = 0;

                // Projdi každého uživatele a pošli e-mail
                foreach ($uzivatele as $uzivatel) {
                    // Odeslat pouze přes e-mail (je povinný)
                    if (odesliEmail($uzivatel['email'], $uzivatel['jmeno'], $predmet, $zprava)) {
                        $odeslano_pocet++;
                    } else {
                        error_log("Nepodařilo se odeslat e-mail uživateli ID: {$uzivatel['id']}, Email: {$uzivatel['email']}");
                    }
                }

                if ($odeslano_pocet > 0) {
                    $message_sent = true; // Nastavíme indikátor úspěšného odeslání
                } else {
                    $error = "Žádné e-maily nebyly odeslány. Možná došlo k chybě při odesílání.";
                }
            }
        } catch (Exception $e) {
            $error = "Došlo k chybě při zpracování: " . $e->getMessage();
        }
    }
}

// --- Funkce pro odeslání e-mailu ---
function odesliEmail($adresa, $jmeno, $predmet, $zprava) {
    // Načti PHPMailer
    require_once $_SERVER['DOCUMENT_ROOT'] . '/PHPMailer/src/Exception.php';
    require_once $_SERVER['DOCUMENT_ROOT'] . '/PHPMailer/src/PHPMailer.php';
    require_once $_SERVER['DOCUMENT_ROOT'] . '/PHPMailer/src/SMTP.php';

    // Použij plně kvalifikované názvy tříd
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

    try {
        // Nastavíme debug na 0 pro produkci
        $mail->SMTPDebug = 0;
        $mail->Debugoutput = 'html';

        $mail->isSMTP();
        $mail->Host       = $GLOBALS['smtp_host']; // smtp-relay.gmail.com z config.php
        $mail->Port       = 465;
        $mail->SMTPAuth   = false; // SMTP Relay nepoužívá heslo
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;

        $mail->CharSet = 'UTF-8';

        // Nastavíme odesílatele a příjemce
        $mail->setFrom($GLOBALS['smtp_user'], 'Nadační fond 414'); // např. noreply@nf414.cz
        $mail->addAddress($adresa, $jmeno);

        $mail->isHTML(true);
        $mail->Subject = $predmet;
        $mail->Body    = $zprava;

        $mail->send();
        return true; // Odeslání proběhlo
    } catch (Exception $e) {
        error_log("PHPMailer Error: " . $e->getMessage()); // Zaloguje chybu do PHP error logu
        return false; // Odeslání selhalo
    }
}

// --- KONEC HLAVNÍ LOGIKY ---

// Začátek HTML (pouze pokud samostatně)
if ($standalone):
    ?>
<!DOCTYPE html>
<html lang="cs" class="themedark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Komunikační systém – Nadační fond 414</title>
    
    <!-- Google Analytics -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G0Y540HBY5B"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'G0Y540HBY5B');
    </script>

    <!-- Odkaz na externí CSS soubor -->
    <link rel="stylesheet" href="css.css">

</head>
<body>
    <div class="container">
        <h1><?= e('Komunikační systém – rozesílání zpráv') ?></h1>

        <?php if ($error): ?>
            <div class="error-message">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($message_sent): ?>
            <div class="success-message">
                <?= e("✅ Zpráva byla úspěšně odeslána na $odeslano_pocet uživatelů.") ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <form id="komunikacni-form" method="post" action="#" class="komunikacni-form">
                <div class="form-group">
                    <label for="level_od"><?= e('Level od:') ?></label>
                    <select id="level_od" name="level_od" required>
                        <?php for ($i = 1; $i <= 11; $i++): ?>
                            <option value="<?= $i ?>" <?= $i == 1 ? 'selected' : '' ?>><?= e($i) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="level_do"><?= e('Level do:') ?></label>
                    <select id="level_do" name="level_do" required>
                        <?php for ($i = 1; $i <= 11; $i++): ?>
                            <option value="<?= $i ?>" <?= $i == 11 ? 'selected' : '' ?>><?= e($i) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label><?= e('Kanály doručení:') ?></label>
                    <div class="checkbox-group">
                        <!-- Email je povinný a vždy zaškrtnutý -->
                        <label><input type="checkbox" name="kanal[]" value="email" checked disabled> Email (povinný)</label>
                        <label><input type="checkbox" name="kanal[]" value="sms" disabled title="Funkce není implementována"> SMS (brzy)</label>
                        <label><input type="checkbox" name="kanal[]" value="whatsapp" disabled title="Funkce není implementována"> WhatsApp (brzy)</label>
                        <label><input type="checkbox" name="kanal[]" value="facebook" disabled title="Funkce není implementována"> Facebook (brzy)</label>
                    </div>
                    <small class="note">Tato verze podporuje pouze odesílání e-mailů.</small>
                </div>

                <div class="form-group">
                    <label for="predmet"><?= e('Předmět zprávy:') ?></label>
                    <input type="text" id="predmet" name="predmet" maxlength="100" required placeholder="Zadejte předmět...">
                </div>

                <div class="form-group">
                    <label for="zprava"><?= e('Text zprávy:') ?></label>
                    <textarea id="zprava" name="zprava" rows="6" maxlength="1000" required placeholder="Zadejte text zprávy..."></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" name="submit" class="btn-primary">
                        <?= e('Odeslat zprávu') ?>
                    </button>
                </div>
            </form>
        </div>

        <div class="card demo-info">
            <h3><?= e('Poznámky:') ?></h3>
            <ul>
                <li><?= e('Zpráva bude odeslána pouze uživatelům s vyplněným e-mailem a stavem "aktivni".') ?></li>
                <li><?= e('Odesílání probíhá přes SMTP Relay (bez hesla).') ?></li>
                <li><?= e('Další kanály (SMS, atd.) budou implementovány později.') ?></li>
            </ul>
        </div>
    </div>
    <?php endif; // konec standalone ?>

    <?php if ($standalone): ?>
</body>
</html>
<?php endif; ?>