<?php
/**
 * Název modulu: Komunikační systém – rozesílání zpráv (Dark Theme)
 * Účel: Interní nástroj pro rozesílání zpráv vybraným uživatelům podle levelu (0–11) nebo na konkrétní e-maily.
 * Může odesílat přes různé kanály (zatím jen e-mail implementován).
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
    header('Location: /login/');
    exit;
}

// Místo použití $_SESSION['stav'] použijeme level
if (!isset($_SESSION['level']) || $_SESSION['level'] < 10) {
    header('Location: /profil/');
    exit;
}

// Načtení uživatelského profilu z DB (pro kontrolu existence)
$stmt = $pdo->prepare("SELECT id, jmeno, level FROM uzivatele WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$profil = $stmt->fetch();

if (!$profil) {
    session_destroy();
    header('Location: /login/');
    exit;
}

// Funkce pro bezpečný výstup
function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// Detekce, zda běží jako samostatná stránka
$standalone = !defined('MODUL');

// --- 🔥 HLAVNÍ LOGIKA ODESÍLÁNÍ ---
$message_sent = false;
$error = '';
$odeslano_pocet = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    // Získej data z formuláře
    $vybrane_levely = $_POST['vybrane_levely'] ?? []; // Např. ['0', '5', '10', '11']
    $kanaly = $_POST['kanal'] ?? []; // Např. ['filantroo', 'email', 'vsechny']
    $predmet = trim($_POST['predmet'] ?? '');
    $zprava = trim($_POST['zprava'] ?? '');
    $emaily_rucne = trim($_POST['emaily_rucne'] ?? '');

    // Ověř vstupní data (validace)
    if (empty($predmet) || empty($zprava) || empty($kanaly)) {
        $error = "Neplatný vstup: Prosím zkontrolujte vyplněné údaje (předmět, zpráva, kanál).";
    } else {
        $odeslano_pocet = 0;
        $odeslano = false;

        try {
            // --- 1. ODESÍLÁNÍ NA UŽIVATELE DLE VYBRANÝCH LEVELŮ (pokud je zaškrtnutý 'filantroo' nebo 'vsechny') ---
            $odesilat_na_uzivatele = in_array('filantroo', $kanaly) || in_array('vsechny', $kanaly);
            if ($odesilat_na_uzivatele && !empty($vybrane_levely)) {
                // Převést pole na čísla a odfiltrovat neplatné
                $vybrane_levely = array_filter(array_map('intval', $vybrane_levely), function($level) {
                    return $level >= 0 && $level <= 11;
                });

                if (!empty($vybrane_levely)) {
                    // Připrav parametry pro dotaz (např. ?, ?, ?)
                    $placeholders = str_repeat('?,', count($vybrane_levely) - 1) . '?';
                    $stmt = $pdo->prepare("
                        SELECT id, jmeno, level, email
                        FROM uzivatele 
                        WHERE level IN ($placeholders) AND level >= 1 AND email IS NOT NULL AND email != ''
                    ");
                    $stmt->execute($vybrane_levely);
                    $uzivatele = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    if (!empty($uzivatele)) {
                        foreach ($uzivatele as $uzivatel) {
                            // Zatím pouze e-mail
                            if (odesliEmail($uzivatel['email'], $uzivatel['jmeno'], $predmet, $zprava, in_array('filantroo', $kanaly))) {
                                $odeslano_pocet++;
                                $odeslano = true;
                            } else {
                                error_log("Nepodařilo se odeslat e-mail uživateli ID: {$uzivatel['id']}, Email: {$uzivatel['email']}");
                            }
                        }
                    }
                }
            }

            // --- 2. ODESÍLÁNÍ NA RUČNĚ ZADANÉ E-MAILOVÉ ADRESY (pokud je zaškrtnutý 'email') ---
            if (in_array('email', $kanaly) && !empty($emaily_rucne)) {
                $emaily_array = array_map('trim', explode(',', $emaily_rucne));

                foreach ($emaily_array as $email_adresa) {
                    if (filter_var($email_adresa, FILTER_VALIDATE_EMAIL)) {
                        if (odesliEmail($email_adresa, $email_adresa, $predmet, $zprava, false)) {
                            $odeslano_pocet++;
                            $odeslano = true;
                        } else {
                            error_log("Nepodařilo se odeslat e-mail na adresu: $email_adresa");
                        }
                    } else {
                        error_log("Neplatný e-mail při odesílání: $email_adresa");
                    }
                }
            }

            // --- 3. ODESÍLÁNÍ PŘES JINÉ KANÁLY (zatím jen simulace) ---
            if (in_array('vsechny', $kanaly) && !empty($vybrane_levely)) {
                // Tady by v budoucnu byla logika pro odeslání na všechny kanály všem vybraným uživatelům
                error_log("INFO: Odeslání přes 'Všechny kanály' bylo požadováno pro levely: " . implode(', ', $vybrane_levely));
            }

            if ($odeslano) {
                $message_sent = true;
            } else {
                $error = "Žádné zprávy nebyly odeslány. Možná nebyly vybrány žádné cílové adresy nebo levely.";
            }
        } catch (Exception $e) {
            $error = "Došlo k chybě při zpracování: " . $e->getMessage();
        }
    }
}

// --- Funkce pro odeslání e-mailu ---
function odesliEmail($adresa, $jmeno, $predmet, $zprava, $je_systém = false) {
    // Načti PHPMailer
    require_once $_SERVER['DOCUMENT_ROOT'] . '/PHPMailer/src/Exception.php';
    require_once $_SERVER['DOCUMENT_ROOT'] . '/PHPMailer/src/PHPMailer.php';
    require_once $_SERVER['DOCUMENT_ROOT'] . '/PHPMailer/src/SMTP.php';

    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

    try {
        $mail->SMTPDebug = 0;
        $mail->Debugoutput = 'html';

        $mail->isSMTP();
        $mail->Host       = $GLOBALS['smtp_host'];
        $mail->Port       = 465;
        $mail->SMTPAuth   = false;
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;

        $mail->CharSet = 'UTF-8';

        if ($je_systém) {
            $mail->setFrom('system@filantroo.cz', 'Filantroo System');
            $mail->addReplyTo('noreply@nf414.cz', 'Nadační fond 414');
        } else {
            $mail->setFrom($GLOBALS['smtp_user'], 'Nadační fond 414');
        }

        $mail->addAddress($adresa, $jmeno);

        $mail->isHTML(true);
        $mail->Subject = $predmet;
        $mail->Body    = $zprava;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("PHPMailer Error: " . $e->getMessage());
        return false;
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

    <!-- CSS pro skrývání pole -->
    <style>
        .form-group.hidden {
            display: none;
        }
        .level-checkboxes {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 5px;
        }
        .level-checkboxes label {
            display: flex;
            align-items: center;
            gap: 3px;
            cursor: pointer;
        }
        .level-checkboxes input[type="checkbox"] {
            accent-color: var(--accent);
            width: 16px;
            height: 16px;
        }
    </style>

    <!-- JavaScript pro skrytí/zobrazení pole -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const emailCheckbox = document.querySelector('input[name="kanal[]"][value="email"]');
            const emailInputDiv = document.getElementById('email-input-div');

            function toggleEmailInput() {
                if (emailCheckbox.checked) {
                    emailInputDiv.classList.remove('hidden');
                } else {
                    emailInputDiv.classList.add('hidden');
                }
            }

            toggleEmailInput();
            emailCheckbox.addEventListener('change', toggleEmailInput);
        });
    </script>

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
                <?= e("✅ Zpráva byla úspěšně odeslána na $odeslano_pocet adresy/kanály.") ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <form id="komunikacni-form" method="post" action="#" class="komunikacni-form">
                <div class="form-group">
                    <label><?= e('Vyberte Level(y):') ?></label>
                    <div class="level-checkboxes">
                        <?php for ($i = 0; $i <= 11; $i++): ?>
                            <label><input type="checkbox" name="vybrane_levely[]" value="<?= $i ?>"> Level <?= $i ?></label>
                        <?php endfor; ?>
                    </div>
                    <small class="note"><?= e('Zvolte jeden nebo více levelů, kterým chcete zprávu doručit.') ?></small>
                </div>

                <div class="form-group">
                    <label><?= e('Kanály doručení:') ?></label>
                    <div class="checkbox-group">
                        <label><input type="checkbox" name="kanal[]" value="vsechny"> Všechny kanály (vývoj)</label>
                        <label><input type="checkbox" name="kanal[]" value="filantroo"> Filantroo (nitro systémový e-mail)</label>
                        <label><input type="checkbox" name="kanal[]" value="email"> E-mail (na konkrétní adresy)</label>
                        <label><input type="checkbox" name="kanal[]" value="sms" disabled title="Funkce není implementována"> SMS (brzy)</label>
                        <label><input type="checkbox" name="kanal[]" value="whatsapp" disabled title="Funkce není implementována"> WhatsApp (brzy)</label>
                        <label><input type="checkbox" name="kanal[]" value="facebook" disabled title="Funkce není implementována"> Facebook (brzy)</label>
                    </div>
                </div>

                <!-- Pole pro ruční zadání e-mailů -->
                <div class="form-group hidden" id="email-input-div">
                    <label for="emaily_rucne"><?= e('Zadejte e-mail(y) (oddělené čárkou):') ?></label>
                    <input type="text" id="emaily_rucne" name="emaily_rucne" placeholder="napr@example.com, jiny@example.com">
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
                <li><?= e('Vyberte jeden nebo více levelů, kterým chcete zprávu doručit.') ?></li>
                <li><?= e('"Všechny kanály": Odešle zprávu uživatelům dle levelu na všechny jejich povolené kanály (zatím jen e-mail).') ?></li>
                <li><?= e('"Filantroo": Odešle zprávu jako systémový e-mail uživatelům dle levelu (na jejich e-maily).') ?></li>
                <li><?= e('"E-mail": Odešle zprávu na ručně zadané e-mailové adresy (zobrazí se pole pro zadání).') ?></li>
                <li><?= e('SMS, WhatsApp, Facebook: Funkce zatím nejsou implementovány, ale plánovány jsou.') ?></li>
            </ul>
        </div>
    </div>
    <?php endif; // konec standalone ?>

    <?php if ($standalone): ?>
</body>
</html>
<?php endif; ?>