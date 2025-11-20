<?php
session_start();
include 'soubortrack.php';

if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    header('Location: prihlaseni.php');
    exit;
}

if (!isset($_SESSION['level']) || $_SESSION['level'] < 4) {
    header('Location: profil.php');
    exit;
}

$message = '';
$error = '';

// Záloha systému
if (isset($_POST['backup_system'])) {
    $backup_dir = 'backups/';
    if (!is_dir($backup_dir)) mkdir($backup_dir, 0755, true);

    $backup_name = 'backup_' . date('Y-m-d_H-i-s') . '.zip';
    $backup_path = $backup_dir . $backup_name;

    // Vytvoření ZIP archivu
    $zip = new ZipArchive();
    if ($zip->open($backup_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
        // Přidání důležitých souborů a složek
        $files_to_backup = [
            'srdcari.json',
            'data.txt',
            'ukoly.json',
            'dokumenty.json',
            'ukoly_content.txt',
            'manual_content.txt',
            'prompt_content.txt',
            'ai_vize_content.txt',
            'fotky/'
        ];

        foreach ($files_to_backup as $file) {
            if (is_file($file)) {
                $zip->addFile($file, $file);
            } elseif (is_dir($file)) {
                $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($file));
                foreach ($iterator as $filename => $file_object) {
                    if ($file_object->isFile()) {
                        $zip->addFile($filename, substr($filename, strlen('./')));
                    }
                }
            }
        }

        $zip->close();
        $message = "✅ Záloha systému byla úspěšně vytvořena: " . $backup_name;
    } else {
        $error = "❌ Nelze vytvořit zálohu.";
    }
}

// Nahrání CSV výpisu
if (isset($_POST['upload_csv']) && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];

    if ($file['error'] === UPLOAD_ERR_OK) {
        $file_path = 'uploads/' . basename($file['name']);
        if (!is_dir('uploads')) mkdir('uploads', 0755, true);

        if (move_uploaded_file($file['tmp_name'], $file_path)) {
            // Načtení a zpracování CSV
            $csv_data = [];
            if (($handle = fopen($file_path, "r")) !== FALSE) {
                $header = fgetcsv($handle, 1000, ";");
                while (($data = fgetcsv($handle, 1000, ";")) !== FALSE) {
                    $csv_data[] = array_combine($header, $data);
                }
                fclose($handle);
            }

            // Uložení zpracovaných dat
            file_put_contents('csv_data.json', json_encode($csv_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

            $message = "✅ CSV výpis byl úspěšně nahrán a zpracován.";
        } else {
            $error = "❌ Nelze uložit soubor.";
        }
    } else {
        $error = "❌ Chyba při nahrávání souboru.";
    }
}

// Seznam záloh
$backup_dir = 'backups/';
$backups = [];
if (is_dir($backup_dir)) {
    $files = scandir($backup_dir);
    foreach ($files as $file) {
        if (pathinfo($file, PATHINFO_EXTENSION) === 'zip') {
            $backups[] = $file;
        }
    }
    rsort($backups); // Nejnovější nahoře
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zálohování — Nadační fond 414</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            padding: 30px;
            font-family: 'Inter', sans-serif;
            background-color: #121212;
            color: #e0e0e0;
        }
        h1 {
            color: #ffffff;
            margin: 0 0 30px;
            font-size: 28px;
            font-weight: 600;
            border-bottom: 1px solid #333;
            padding-bottom: 10px;
        }
        .section {
            background: #1e1e1e;
            padding: 25px;
            border-radius: 8px;
            margin: 20px 0;
            border: 1px solid #333;
        }
        .section h2 {
            color: #ffffff;
            margin: 0 0 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #444;
            font-size: 20px;
            font-weight: 600;
        }
        .form-group {
            margin: 20px 0;
        }
        label {
            display: block;
            margin-bottom: 10px;
            font-weight: 500;
            color: #cccccc;
        }
        input[type="file"],
        button {
            padding: 10px 15px;
            background: #2d2d2d;
            border: 1px solid #444;
            color: #ffffff;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            border-radius: 4px;
            cursor: pointer;
        }
        button {
            background: #3498db;
            transition: background 0.2s;
        }
        button:hover {
            background: #2980b9;
        }
        .message {
            padding: 12px;
            border-radius: 6px;
            margin: 20px 0;
            font-weight: 500;
            background: #1a3a2a;
            color: #a0e0a0;
            border: 1px solid #2a5a3a;
        }
        .error {
            padding: 12px;
            border-radius: 6px;
            margin: 20px 0;
            font-weight: 500;
            background: #3a1a1a;
            color: #e0a0a0;
            border: 1px solid #5a2a2a;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: #1e1e1e;
            border-radius: 8px;
            margin: 20px 0;
            overflow: hidden;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #333;
        }
        th {
            background: #2a2a2a;
            font-weight: 600;
            color: #ffffff;
            font-size: 13px;
            text-transform: uppercase;
        }
        tr:hover {
            background-color: #2d2d2d;
        }
        .btn-download {
            background: #2ecc71;
            color: white;
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
        }
        .btn-download:hover {
            background: #27ae60;
        }
    </style>
</head>
<body>

    <h1>💾 Zálohování & CSV výpisy</h1>

    <?php if ($message): ?>
        <div class="message"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <!-- Záloha systému -->
    <div class="section">
        <h2>🔐 Záloha systému</h2>
        <p>Vytvoří kompletní zálohu všech důležitých souborů a dat.</p>
        <form method="POST">
            <button type="submit" name="backup_system">Vytvořit zálohu</button>
        </form>
    </div>

    <!-- Nahrání CSV výpisu -->
    <div class="section">
        <h2>📊 Nahrání CSV výpisu z účtu</h2>
        <p>Podporované formáty: CSV s oddělovačem středník (;)</p>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="csv_file">Vyberte CSV soubor:</label>
                <input type="file" name="csv_file" id="csv_file" accept=".csv" required>
            </div>
            <button type="submit" name="upload_csv">Nahrát a zpracovat</button>
        </form>
    </div>

    <!-- Seznam záloh -->
    <div class="section">
        <h2>🗄️ Existující zálohy</h2>
        <?php if (!empty($backups)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Název souboru</th>
                        <th>Velikost</th>
                        <th>Datum</th>
                        <th>Akce</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($backups as $backup): ?>
                        <tr>
                            <td><?= htmlspecialchars($backup, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= round(filesize($backup_dir . $backup) / 1024, 2) ?> KB</td>
                            <td><?= date('d.m.Y H:i', filemtime($backup_dir . $backup)) ?></td>
                            <td>
                                <a href="<?= $backup_dir . $backup ?>" class="btn-download" download>Stáhnout</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>📭 Zatím neexistuje žádná záloha.</p>
        <?php endif; ?>
    </div>

</body>
</html>