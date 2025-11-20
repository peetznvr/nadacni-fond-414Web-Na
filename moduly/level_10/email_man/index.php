<?php
// Email_man_414 – odesílání e-mailů

$app_name = "Email_man_414";

// 🔐 Načtení konfigurace z /www/config/config.php
$config_path = $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

if (!file_exists($config_path)) {
    die("❌ Chyba: Konfigurační soubor nebyl nalezen: " . htmlspecialchars($config_path));
}

require_once $config_path;

// Ověření, že $smtpConfig existuje
if (!isset($smtpConfig)) {
    die("❌ Chyba: Proměnná \$smtpConfig není definována v config.php.");
}

// Extrahování SMTP údajů
$smtp_host = $smtpConfig['host'] ?? 'localhost';
$smtp_port = $smtpConfig['port'] ?? 587;
$smtp_username = $smtpConfig['username'] ?? '';
$smtp_password = $smtpConfig['password'] ?? '';
$from_email = $smtpConfig['from_email'] ?? $smtp_username;
$from_name = $smtpConfig['from_name'] ?? $app_name;

// ✅ Načtení PHPMaileru (předpokládáme, že je ve složce PHPMailer/)
require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recipient = trim($_POST['recipient'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $body = trim($_POST['body'] ?? '');
    $sender_name = trim($_POST['sender_name'] ?? '');

    if (empty($recipient) || empty($subject) || empty($body)) {
        $message = "Vyplňte všechna povinná pole (příjemce, předmět, tělo zprávy).";
        $message_type = 'error';
    } elseif (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        $message = "Zadejte platnou e-mailovou adresu příjemce.";
        $message_type = 'error';
    } else {
        $recipient = htmlspecialchars($recipient, ENT_QUOTES, 'UTF-8');
        $subject = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');
        $body = htmlspecialchars($body, ENT_QUOTES, 'UTF-8');
        $sender_name = htmlspecialchars($sender_name, ENT_QUOTES, 'UTF-8');

        $mail = new PHPMailer\PHPMailer\PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = $smtp_host;
            $mail->SMTPAuth = true;
            $mail->Username = $smtp_username;
            $mail->Password = $smtp_password;
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = $smtp_port;

            $mail->setFrom($from_email, $from_name);
            $mail->addAddress($recipient);
            $mail->Subject = $subject;
            $mail->Body = nl2br($body);
            $mail->isHTML(true);

            // Příloha
            if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
                $tmp = $_FILES['attachment']['tmp_name'];
                $name = $_FILES['attachment']['name'];

                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $tmp);
                finfo_close($finfo);

                $allowed = ['image/jpeg', 'image/png', 'application/pdf', 'text/plain', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
                if (!in_array($mime, $allowed)) {
                    throw new Exception('Nepovolený typ souboru.');
                }
                if ($_FILES['attachment']['size'] > 5 * 1024 * 1024) {
                    throw new Exception('Příloha příliš velká (max. 5 MB).');
                }

                $mail->addAttachment($tmp, $name);
            }

            $mail->send();
            $message = "✅ E-mail byl úspěšně odeslán!";
            $message_type = 'success';

        } catch (Exception $e) {
            $message = "❌ Chyba: " . htmlspecialchars($mail->ErrorInfo, ENT_QUOTES, 'UTF-8');
            $message_type = 'error';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', sans-serif; background: #f5f7fa; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        h1 { text-align: center; margin-bottom: 20px; color: #2c3e50; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: 600; }
        input, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        textarea { height: 150px; resize: vertical; }
        .btn { background: #3498db; color: white; border: none; padding: 12px; width: 100%; border-radius: 5px; font-weight: bold; cursor: pointer; }
        .btn:hover { background: #2980b9; }
        .alert { padding: 12px; margin-bottom: 20px; border-radius: 5px; font-weight: bold; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>
    <div class="container">
        <h1><?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></h1>

        <?php if ($message): ?>
            <div class="alert alert-<?= $message_type ?>"><?= $message ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="recipient">Příjemce (e-mail) *</label>
                <input type="email" name="recipient" value="<?= htmlspecialchars($recipient ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="form-group">
                <label for="subject">Předmět *</label>
                <input type="text" name="subject" value="<?= htmlspecialchars($subject ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="form-group">
                <label for="sender_name">Vaše jméno (volitelné)</label>
                <input type="text" name="sender_name" value="<?= htmlspecialchars($sender_name ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label for="body">Tělo zprávy *</label>
                <textarea name="body" required><?= htmlspecialchars($body ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
            <div class="form-group">
                <label for="attachment">Příloha (max. 5 MB)</label>
                <input type="file" name="attachment">
            </div>
            <button type="submit" class="btn">Odeslat e-mail</button>
        </form>
    </div>
</body>
</html>