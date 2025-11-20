<?php
session_start();

// Pokud není uživatel přihlášený, přesměruj na login
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    header('Location: prihlaseni.php');
    exit;
}

$error = $success = null;

// Pokud je odeslán formulář
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nove_heslo = $_POST['nove_heslo'] ?? '';
    $nove_heslo_znovu = $_POST['nove_heslo_znovu'] ?? '';

    if (empty($nove_heslo) || empty($nove_heslo_znovu)) {
        $error = "Vyplňte obě pole.";
    } elseif ($nove_heslo !== $nove_heslo_znovu) {
        $error = "Hesla se neshodují.";
    } elseif (strlen($nove_heslo) < 6) {
        $error = "Heslo musí mít alespoň 6 znaků.";
    } else {
        // 🔌 Načtení konfigurace – používá tvůj config.php
        require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

        try {
            $hashed_password = password_hash($nove_heslo, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE uzivatele SET heslo = ? WHERE email = ?");
            $rows = $stmt->execute([$hashed_password, $_SESSION['email']]);

            if ($rows > 0) {
                $success = "✅ Heslo bylo úspěšně změněno!";
                // Volitelně: obnov session nebo odhlaš
            } else {
                $error = "❌ Nepodařilo se změnit heslo. Uživatel nebyl nalezen.";
            }

        } catch (PDOException $e) {
            $error = "❌ Chyba databáze.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>🔐 Změna hesla — Nadační fond 414</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 500px; margin: 50px auto; background: #f8f9fa; }
        .form-container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        input { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        button { background: #28a745; color: white; border: none; padding: 12px; width: 100%; border-radius: 4px; cursor: pointer; font-size: 1em; margin-top: 20px; }
        button:hover { background: #218838; }
        .success { color: green; background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .error { color: red; background: #f8d7da; padding: 15px; border-radius: 5px; margin: 20px 0; }
        a { display: block; text-align: center; margin-top: 20px; color: #3498db; text-decoration: none; }
    </style>
</head>
<body>
    <div class="form-container">
        <h2 style="text-align:center;">🔐 Změna hesla</h2>

        <?php if (isset($success)): ?>
            <div class="success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
            <a href="/profil/">← Zpět do profilu</a>
        <?php else: ?>
            <?php if (isset($error)): ?>
                <div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="password" name="nove_heslo" placeholder="Nové heslo (min. 6 znaků)" required>
                <input type="password" name="nove_heslo_znovu" placeholder="Nové heslo znovu" required>
                <button type="submit">Změnit heslo</button>
            </form>
            <a href="/profil/">← Zpět do profilu</a>
        <?php endif; ?>
    </div>
</body>
</html>