<?php session_start(); ?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Prší – Online pro 2 hráče</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; padding: 20px; }
        .box { background: white; padding: 20px; margin: 15px 0; border-radius: 8px; max-width: 500px; }
        input, button { padding: 8px 12px; font-size: 16px; }
        button { background: #4CAF50; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #45a049; }
    </style>
</head>
<body>
    <h1>🃏 Prší – Online hra pro 2 hráče</h1>

    <div class="box">
        <h2>Vytvořit hru</h2>
        <form action="hra.php" method="post">
            <button type="submit" name="vytvorit">Vytvořit hru</button>
        </form>
        <p><em>Obdržíš kód pro pozvání přítele.</em></p>
    </div>

    <div class="box">
        <h2>Připojit se ke hře</h2>
        <form action="hra.php" method="post">
            <input type="text" name="kod" placeholder="Zadej 6znakový kód" required maxlength="6" pattern="[A-Z0-9]{6}">
            <button type="submit" name="pripojit">Připojit se</button>
        </form>
    </div>
</body>
</html>