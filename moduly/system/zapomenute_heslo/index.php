<?php
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Neplatný formát e-mailu.';
    } else {
        // Najdi uživatele
        $stmt = $pdo->prepare("SELECT id, email, jmeno FROM uzivatele WHERE email = :email LIMIT 1");
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Vždy zobraz stejnou zprávu (pro bezpečnost proti vyšetřování e-mailů)
        $success = 'Pokud e-mail existuje v naší databázi, byl odeslán odkaz pro obnovení hesla.';

        if ($user) {
            // Připrav odkaz BEZ tokenu – jen s e-mailem
            $reset_url = ($_SERVER['HTTPS'] ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/moduly/system/zapomenute_heslo/nove_heslo.php?email=' . urlencode($user['email']);

            // Odešli e-mail
            $subject = 'Obnovení hesla – Váš systém';
            $message = "
                <p>Dobrý den, " . htmlspecialchars($user['jmeno']) . ",</p>
                <p>požádali jste o obnovení hesla.</p>
                <p>Klikněte na následující odkaz:</p>
                <p><a href='$reset_url'>Obnovit heslo</a></p>
                <p><strong>❗ Tento odkaz je trvalý – používejte ho jen v testovacím prostředí!</strong></p>
            ";
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "From: podpora@vasedomena.cz\r\n";

            mail($user['email'], $subject, $message, $headers);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Obnovení hesla</title>
    <link rel="stylesheet" href="/css/global.css">
    <style>
        body { background: #f5f7fa; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .card { background: white; padding: 2rem; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 100%; max-width: 400px; }
        h2 { text-align: center; color: #333; margin-bottom: 1.5rem; }
        label { display: block; margin-bottom: 0.5rem; font-weight: bold; }
        input[type="email"] { width: 100%; padding: 0.75rem; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; font-size: 1rem; }
        button { width: 100%; padding: 0.75rem; background: #007bff; color: white; border: none; border-radius: 5px; font-size: 1rem; cursor: pointer; margin-top: 1rem; }
        button:hover { background: #0056b3; }
        .message { padding: 1rem; border-radius: 5px; margin-top: 1rem; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Obnovení hesla</h2>

        <?php if (!empty($success)): ?>
            <div class="message success"><?= $success ?></div>
        <?php elseif (!empty($error)): ?>
            <div class="message error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <label for="email">Zadejte svůj e-mail:</label>
            <input type="email" name="email" id="email" required>
            <button type="submit">Odeslat odkaz</button>
        </form>
    </div>
</body>
</html>