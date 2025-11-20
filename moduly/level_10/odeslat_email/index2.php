<?php
/**
 * Název modulu: Komunikační systém – rozesílání zpráv (Dark Theme)
 * Účel: Interní nástroj pro rozesílání zpráv vybraným uživatelům podle levelu (1–11) nebo na konkrétní e-maily.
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
    $kanaly = $_POST['kanal'] ?? []; // Např. ['filantroo', 'email']
    $predmet = trim($_POST['predmet'] ?? '');
    $zprava = trim($_POST['zprava'] ?? '');
    $emaily_rucne = trim($_POST['emaily_rucne'] ?? ''); // 👈 NOVÉ

    // Ověř vstupní data (validace)
    if (empty($predmet) || empty($zprava) || empty($kanaly)) {
        $error = "Neplatný vstup: Prosím zkontrolujte vyplněné údaje (předmět, zpráva, kanál).";
    } else {
        $odeslano_pocet = 0;
        $odeslano = false;

        try {
            // --- 1. ODESÍLÁNÍ NA UŽIVATELE DLE LEVELU (pokud je zaškrtnutý 'filantroo') ---
            if (in_array('filantroo', $kanaly)) {
                // Načti uživatele z DB (pouze ti, co mají email)
                $stmt = $pdo->prepare("
                    SELECT id, jmeno, email
                    FROM uzivatele 
                    WHERE level BETWEEN ? AND ? AND stav = 'aktivni' AND email IS NOT NULL AND email != ''
                ");
                $stmt->execute([$level_od, $level_do]);
                $uzivatele = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (!empty($uzivatele)) {
                    foreach ($uzivatele as $uzivatel) {
                        if (odesliEmail($uzivatel['email'], $uzivatel['jmeno'], $predmet, $zprava, true)) { // 👈 NOVÉ: je_systém = true
                            $odeslano_pocet++;
                            $odeslano = true;
                        } else {
                            error_log("Nepodařilo se odeslat e-mail uživateli ID: {$uzivatel['id']}, Email: {$uzivatel['email']}");
                        }
                    }
                } else {
                    // Můžeš chtít varovat, pokud nejsou žádní uživatelé, ale je zaškrtnutý 'filantroo'
                    // error = "Nenalezeni žádní uživatelé pro odeslání přes 'filantroo'.";
                    // Prozatím to přeskočíme, pokud je zaškrtnutý i 'email'.
                }
            }

            // --- 2. ODESÍLÁNÍ NA RUČNĚ ZADANÉ E-MAILOVÉ ADRESY (pokud je zaškrtnutý 'email') ---
            if (in_array('email', $kanaly) && !empty($emaily_rucne)) {
                // Rozděl e-maily podle čárky a ořízni mezery
                $emaily_array = array_map('trim', explode(',', $emaily_rucne));
                // Možná by bylo dobré odfiltrovat neplatné e-maily, ale pro zjednodušení to zatím přeskočíme

                foreach ($emaily_array as $email_adresa) {
                    if (filter_var($email_adresa, FILTER_VALIDATE_EMAIL)) { // 👈 NOVÉ: Základní kontrola platnosti e-mailu
                        if (odesliEmail($email_adresa, $email_adresa, $predmet, $zprava, false)) { // 👈 NOVÉ: je_systém = false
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

            if ($odeslano) {
                $message_sent = true; // Nastavíme indikátor úspěšného odeslání
            } else {
                $error = "Žádné e-maily nebyly odeslány. Možná nebyly vybrány žádné cílové adresy.";
            }
        } catch (Exception $e) {
            $error = "Došlo k chybě při zpracování: " . $e->getMessage();
        }
    }
}

// --- Funkce pro odeslání e-mailu ---
function odesliEmail($adresa, $jmeno, $predmet, $zprava, $je_systém = false) { // 👈 NOVÉ: Přidán parametr $je_systém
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

        // 👇 NOVÉ: Nastavení odesílatele podle typu zprávy
        if ($je_systém) {
            $mail->setFrom('system@filantroo.cz', 'Filantroo System'); // 👈 Můžeš změnit na skutečnou systémovou adresu
            $mail->addReplyTo('noreply@nf414.cz', 'Nadační fond 414'); // Možná chceš mít jinou adresu pro odpovědi na systémové zprávy
        } else {
            $mail->setFrom($GLOBALS['smtp_user'], 'Nadační fond 414'); // např. noreply@nf414.cz
        }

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

    <!-- 👇 NOVÉ: CSS pro skrývání pole -->
    <style>
        .form-group.hidden {
            display: none;
        }
    </style>

    <!-- 👇 NOVÉ: JavaScript pro skrytí/zobrazení pole -->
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

            // Spusť při načtení stránky (pro případ, že je checkbox zaškrtnutý výchozím stavem)
            toggleEmailInput();

            // Přidej posluchač události na změnu checkboxu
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
                <?= e("✅ Zpráva byla úspěšně odeslána na $odeslano_pocet adresy.") ?>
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
                        <label><input type="checkbox" name="kanal[]" value="filantroo"> Filantroo (nitro systémový e-mail)</label>
                        <label><input type="checkbox" name="kanal[]" value="email"> E-mail (na konkrétní adresy)</label>
                    </div>
                </div>

                <!-- 👇 NOVÉ: Pole pro ruční zadání e-mailů -->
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
                <li><?= e('Zaškrtnutí "Filantroo" pošle zprávu uživatelům dle vybraného rozsahu levelů na jejich e-maily.') ?></li>
                <li><?= e('Zaškrtnutí "E-mail" umožní zadat konkrétní e-mailové adresy, na které se zpráva odešle.') ?></li>
                <li><?= e('Pokud je zaškrtnut "E-mail", objeví se pole pro zadání adres.') ?></li>
                <li><?= e('Systémové zprávy (Filantroo) budou odeslány z adresy system@filantroo.cz.') ?></li>
            </ul>
        </div>
    </div>
    <?php endif; // konec standalone ?>

    <?php if ($standalone): ?>
</body>
</html>
<?php endif; ?>