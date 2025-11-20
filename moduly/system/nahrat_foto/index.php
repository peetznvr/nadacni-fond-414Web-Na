<?php
session_start();

// Ověření přihlášení
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    header('Location: prihlaseni.php');
    exit;
}

if (!isset($_SESSION['stav']) || $_SESSION['stav'] !== 'schvaleny') {
    header('Location: cekani.php');
    exit;
}

// Načtení databázového připojení z externího configu
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

$error = '';
$success = '';
$email = $_SESSION['email'];

// Zpracování nahrání souboru
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES['foto'])) {
    $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/fotky/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $image_info = @getimagesize($_FILES['foto']['tmp_name']);
    if (!$image_info) {
        $error = "Soubor není platný obrázek.";
    } else {
        $allowed_types = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF];
        $file_type = $image_info[2];
        if (!in_array($file_type, $allowed_types)) {
            $error = "Povoleny jsou pouze JPEG, PNG nebo GIF.";
        } elseif ($_FILES['foto']['size'] > 2 * 1024 * 1024) {
            $error = "Fotografie nesmí být větší než 2 MB.";
        } else {
            $safe_email = preg_replace('/[^a-zA-Z0-9._-]/', '_', $email);
            switch ($file_type) {
                case IMAGETYPE_JPEG: $extension = 'jpg'; break;
                case IMAGETYPE_PNG:  $extension = 'png'; break;
                case IMAGETYPE_GIF:  $extension = 'gif'; break;
                default:             $extension = 'png';
            }
            $filename = $safe_email . '.' . $extension;
            $target_path = $upload_dir . $filename;
            $db_path = 'fotky/' . $filename;

            if (move_uploaded_file($_FILES['foto']['tmp_name'], $target_path)) {
                $stmt = $pdo->prepare("UPDATE uzivatele SET foto_path = ? WHERE email = ?");
                $stmt->execute([$db_path, $email]);
                $success = "Fotografie byla úspěšně nahrána.";
            } else {
                $error = "Nepodařilo se uložit fotografii na server.";
            }
        }
    }
}

// Načtení aktuální fotografie
$stmt = $pdo->prepare("SELECT foto_path FROM uzivatele WHERE email = ?");
$stmt->execute([$email]);
$current_photo = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nahrát fotografii — Nadační fond 414</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { margin: 0; padding: 0; font-family: 'Inter', sans-serif; background-color: #f8f9fa; color: #4A5B6B; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .form-container { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); width: 100%; max-width: 500px; }
        .logo { text-align: center; margin-bottom: 20px; }
        .logo img { height: 40px; }
        h1 { text-align: center; color: #2c3e50; font-size: 1.5em; margin: 0 0 20px; font-weight: 600; }
        label { display: block; margin: 20px 0 8px; font-weight: 600; color: #2c3e50; }
        input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; font-size: 15px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #3498db; color: white; border: none; border-radius: 8px; font-size: 15px; font-weight: 600; cursor: pointer; margin-top: 20px; }
        button:hover { background: #2980b9; }
        .error { background: #fdf2f2; color: #dc2626; padding: 12px; border-radius: 8px; margin: 15px 0; font-weight: 500; border: 1px solid #fca5a5; text-align: center; }
        .success { background: #f0fdf4; color: #16a34a; padding: 12px; border-radius: 8px; margin: 15px 0; font-weight: 500; border: 1px solid #a7f3d0; text-align: center; }
        .current-photo { text-align: center; margin: 20px 0; }
        .current-photo img { max-width: 150px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .back-link { display: block; text-align: center; margin-top: 20px; color: #3498db; text-decoration: none; font-weight: 500; font-size: 0.9em; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="form-container">
        <div class="logo"><img src="logo.png" alt="Nadační fond 414"></div>
        <h1>Nahrát fotografii</h1>

        <?php if ($current_photo && file_exists($_SERVER['DOCUMENT_ROOT'] . '/' . $current_photo)): ?>
            <div class="current-photo">
                <p>Aktuální fotografie:</p>
                <img src="/<?= htmlspecialchars($current_photo, ENT_QUOTES, 'UTF-8') ?>" alt="Aktuální profilová fotografie">
            </div>
        <?php endif; ?>

        <?php if ($error): ?><div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <?php if ($success): ?>
            <div class="success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
            <a href="/profil/index.php" class="back-link">→ Zpět do profilu</a>
        <?php else: ?>
            <form method="POST" enctype="multipart/form-data">
                <label>Fotografie (PNG/JPG/GIF, max. 2 MB)</label>
                <input type="file" name="foto" accept="image/png, image/jpeg, image/gif" required>
                <button type="submit">Nahrát fotografii</button>
            </form>
            <a href="/profil/index.php" class="back-link">← Zpět do profilu</a>
        <?php endif; ?>
    </div>
</body>
</html>