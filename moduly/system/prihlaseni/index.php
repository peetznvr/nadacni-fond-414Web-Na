<?php
session_start();

// Kontrola, zda je uživatel již přihlášen, nebo se má přihlásit pomocí "Remember Me"

$error = null;

// --- 🔁 Pokus o automatické přihlášení přes "Remember Me" ---
if (!isset($_SESSION['auth']) && isset($_COOKIE['remember_token'])) {
    // Pouze pokud není auth, zkusíme token
    require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';
    if (isset($pdo)) {
        $cookie = $_COOKIE['remember_token'];
        if (strpos($cookie, ':') !== false) {
            [$selector, $validator] = explode(':', $cookie, 2);
            
            try {
                $stmt = $pdo->prepare("SELECT user_id, validator_hash, expires_at FROM remember_tokens WHERE selector = ? AND expires_at > NOW()");
                $stmt->execute([$selector]);
                $token = $stmt->fetch();
                
                if ($token && hash_equals($token['validator_hash'], hash('sha256', $validator))) {
                    // ✅ Token platný – načti a ověř uživatele
                    $userStmt = $pdo->prepare("SELECT id, email, jmeno, level FROM uzivatele WHERE id = ?");
                    $userStmt->execute([$token['user_id']]);
                    $user = $userStmt->fetch();

                    // Nová kontrola: Vyžadujeme Level >= 1
                    if ($user && (int)$user['level'] >= 1) {
                        $_SESSION['auth'] = true;
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['email'] = $user['email'];
                        $_SESSION['jmeno'] = $user['jmeno'];
                        $_SESSION['level'] = (int)$user['level'];
                        
                        // 🔄 Rotace tokenu (Security)
                        $newSelector = bin2hex(random_bytes(6));
                        $newValidator = bin2hex(random_bytes(32));
                        $newHash = hash('sha256', $newValidator);
                        $newExpires = date('Y-m-d H:i:s', strtotime('+30 days'));

                        $pdo->prepare("UPDATE remember_tokens SET selector = ?, validator_hash = ?, expires_at = ? WHERE user_id = ? AND selector = ?")
                            ->execute([$newSelector, $newHash, $newExpires, $token['user_id'], $selector]); // Přidána podmínka selector

                        setcookie('remember_token', $newSelector . ':' . $newValidator, [
                            'expires' => strtotime('+30 days'),
                            'path' => '/',
                            // 'domain' => '', // Necháme prázdné nebo zakomentované pro auto-detekci
                            'secure' => true,
                            'httponly' => true,
                            'samesite' => 'Strict'
                        ]);
                        header('Location: /profil/');
                        exit;
                    } else {
                        // Level < 1 (neaktivní) nebo uživatel nenalezen
                        $error = "Váš účet není aktivní (vyžaduje Level 1). Dokončete prosím registraci.";
                        setcookie('remember_token', '', time() - 3600, '/', '', true, true);
                    }
                } else {
                    // ❌ Neplatný token – vymaž cookie
                    setcookie('remember_token', '', time() - 3600, '/', '', true, true);
                }
            } catch (PDOException $e) {
                 // Chyba DB pri overeni tokenu
            }
        }
    }
}

// Přesměruj, pokud je uživatel aktuálně přihlášen (ať už přes session nebo cookie)
if (isset($_SESSION['auth']) && $_SESSION['auth'] === true) {
    header('Location: /profil/');
    exit;
}

// --- 🔑 Zpracování POST požadavku (Standardní přihlášení) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $heslo = $_POST['heslo'] ?? '';
    $remember = !empty($_POST['remember']);

    if (empty($email) || empty($heslo)) {
        $error = "Vyplňte všechna pole.";
    } else {
        require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

        try {
            $stmt = $pdo->prepare("SELECT id, email, heslo, jmeno, level FROM uzivatele WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($heslo, $user['heslo'])) {
                // NOVÁ KONTROLA: Ověř Level >= 1
                if ((int)$user['level'] >= 1) { 
                    $_SESSION['auth'] = true;
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['email'] = $email;
                    // Sloupec 'stav' jsme zrušili, ale pokud jej někde vyžadujete, použijte Level:
                    // $_SESSION['stav'] = ($user['level'] >= 1) ? 'aktivni' : 'neaktivni';
                    $_SESSION['jmeno'] = $user['jmeno'];
                    $_SESSION['level'] = (int)$user['level'];

                    // 🔒 "Remember Me" – ulož tokeny
                    if ($remember) {
                        $selector = bin2hex(random_bytes(6));
                        $validator = bin2hex(random_bytes(32));
                        $hash = hash('sha256', $validator);
                        $expires = date('Y-m-d H:i:s', strtotime('+30 days'));

                        // Odstraň staré tokeny pro tohoto uživatele (volitelné, pro bezpečnost)
                        $pdo->prepare("DELETE FROM remember_tokens WHERE user_id = ?")->execute([$user['id']]);

                        $pdo->prepare("INSERT INTO remember_tokens (user_id, selector, validator_hash, expires_at) VALUES (?, ?, ?, ?)")
                            ->execute([$user['id'], $selector, $hash, $expires]);

                        setcookie('remember_token', $selector . ':' . $validator, [
                            'expires' => strtotime('+30 days'),
                            'path' => '/',
                            // 'domain' => '', 
                            'secure' => true,
                            'httponly' => true,
                            'samesite' => 'Strict'
                        ]);
                    }

                    header('Location: /profil/');
                    exit;
                } else {
                    // Level je 0
                    $error = "Váš účet není aktivní (vyžaduje Level 1). Dokončete prosím registraci a vyplňte profil.";
                }
            } else {
                $error = "Špatný email nebo heslo.";
            }
        } catch (PDOException $e) {
            $error = "Chyba připojení k databázi.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Přihlášení — Nadační fond 414</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }
        .login-container {
            width: 100%;
            max-width: 420px;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header h1 {
            margin: 0;
            color: #2c3e50;
            font-size: 28px;
            font-weight: 600;
        }
        .login-header p {
            margin: 8px 0 0;
            color: #7f8c8d;
            font-size: 14px;
        }
        .error {
            color: #e74c3c;
            background: #fdf2f2;
            padding: 12px;
            border-radius: 4px;
            margin: 15px 0;
            border: 1px solid #f5c6cb;
            font-size: 14px;
        }
        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 16px;
            box-sizing: border-box;
            margin-bottom: 15px;
        }
        button {
            width: 100%;
            padding: 14px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
        }
        button:hover {
            background: #2980b9;
        }
        .remember {
            display: flex;
            align-items: center;
            margin: 15px 0;
        }
        .remember input {
            margin: 0 8px 0 0;
            width: auto;
        }
        .footer-links {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
            color: #7f8c8d;
        }
        .footer-links a {
            color: #3498db;
            text-decoration: none;
            margin: 0 10px;
        }
        .footer-links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>🔑 Přihlášení</h1>
            <p>Nadační fond 414 — Komunita Srdcařů</p>
        </div>

        <?php if (isset($error)): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="heslo" placeholder="Heslo" required>
            <div class="remember">
                <input type="checkbox" name="remember" id="remember">
                <label for="remember">Zapamatovat si mě</label>
            </div>
            <button type="submit">Přihlásit se</button>
        </form>

        <div class="footer-links">
            <a href="/moduly/system/zapomenute_heslo/">Zapomenuté heslo</a> |
            <a href="/moduly/system/registrace/">Registrace</a>
        </div>
    </div>
</body>
</html>