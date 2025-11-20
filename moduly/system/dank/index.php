<?php
/**
 * @Funkce: Zobrazuje potvrzovací stránku po úspěšné registraci.
 * @Vstup: Žádný (předpokládá se, že uživatel byl přesměrován sem po úspěšné registraci).
 * @Výstup: HTML stránka s potvrzovací zprávou.
 * @Závislosti: Žádné.
 */

session_start();
// Pokud uživatel přišel přímo na tuto stránku bez registrace, přesměrujeme ho na úvod
if (!isset($_SESSION['just_registered']) || $_SESSION['just_registered'] !== true) {
    header('Location: index.php');
    exit;
}
// Resetujeme příznak, aby se stránka nedala znovu načíst
unset($_SESSION['just_registered']);
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Děkujeme — Nadační fond 414</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
            color: #4A5B6B;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            width: 100%;
            max-width: 500px;
            text-align: center;
        }
        .success {
            background: #f0fff4;
            border: 1px solid #a8e6cf;
            color: #006d43;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 16px;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #e74c3c;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            margin-top: 20px;
        }
        .btn:hover {
            background: #c0392b;
        }
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo img {
            height: 40px;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="logo">
            <img src="logo.png" alt="Nadační fond 414">
        </div>

        <div class="success">
            <h2>✅ Děkujeme za registraci!</h2>
            <p>Vaše přihláška byla úspěšně odeslána. Potvrzovací e-mail jsme vám zaslali.</p>
            <p><strong>Po schválení vás kontaktujeme a poskytneme přístupové údaje.</strong></p>
        </div>

        <a href="index.php" class="btn">← Zpět na úvodní stránku</a>
    </div>

</body>
</html>