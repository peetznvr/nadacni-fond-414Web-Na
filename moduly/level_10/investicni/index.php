<?php
// Zapni chyby jen pro ladění (později smaž nebo zakomentuj)
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Načtení email funkce
require_once 'email.php';

// Ověření přihlášení
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    header('Location: prihlaseni.php');
    exit;
}

if (!isset($_SESSION['level']) || $_SESSION['level'] < 4) {
    header('Location: profil.php');
    exit;
}

// Připojení k databázi
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

// Debug: ověření připojení (můžeš smazat později)
if (isset($pdo) && $pdo instanceof PDO) {
    // echo "<!-- DB připojena úspěšně -->"; // nebo pro test viditelně:
    // echo "<div style='background:#000;color:#0f0;padding:8px;'>✅ DB OK</div>";
} else {
    die("Chyba: Nelze připojit k databázi.");
}

$message = '';
$error = '';

// === ZPRACOVÁNÍ PŘIŘAZENÍ INVESTIČNÍHO LISTU ===
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['assign_bond'])) {
    $bond_id = trim($_POST['bond_id']);
    $user_email_to_assign = trim($_POST['user_email']);

    // Validace vstupu
    if (empty($bond_id) || empty($user_email_to_assign)) {
        $error = "Chybí ID listu nebo e-mail uživatele.";
    } else {
        try {
            // 1. Zkontroluj, zda bond existuje a není přiřazený
            $stmt = $pdo->prepare("SELECT * FROM investicni_listy WHERE id = ? LIMIT 1");
            $stmt->execute([$bond_id]);
            $bond = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$bond) {
                $error = "Investiční list s ID '$bond_id' neexistuje.";
            } elseif ($bond['prirazen']) {
                $error = "Investiční list ID '$bond_id' je již přiřazen.";
            } else {
                // 2. Najdi schváleného uživatele podle e-mailu
                $stmt = $pdo->prepare("SELECT * FROM uzivatele WHERE email = ? AND schvalen = 1 LIMIT 1");
                $stmt->execute([$user_email_to_assign]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$user) {
                    $error = "Uživatel s e-mailem '$user_email_to_assign' nebyl nalezen nebo není schválen.";
                } else {
                    // 3. Přiřaď list
                    $stmt = $pdo->prepare("
                        UPDATE investicni_listy 
                        SET prirazen = 1, 
                            prirazen_email = ?, 
                            prirazen_datum = NOW() 
                        WHERE id = ?
                    ");
                    $stmt->execute([$user_email_to_assign, $bond_id]);

                    $message = "Investiční list ID '$bond_id' byl přiřazen uživateli " . htmlspecialchars($user['jmeno'] ?? 'neznámý') . ".";

                    // 4. Odešli e-mail
                    $subject = 'Potvrzení o přiřazení investičního listu';
                    $body = "
                        <h2>Přiřazení investičního listu</h2>
                        <p>Dobrý den, " . htmlspecialchars($user['jmeno'] ?? 'uživateli') . ",</p>
                        <p>tímto potvrzujeme, že vám byl úspěšně přiřazen investiční list s ID: <strong>" . htmlspecialchars($bond_id) . "</strong>.</p>
                        <p>Pro více informací navštivte svůj profil v našem interním systému.</p>
                        <p>S pozdravem,<br><strong>Tým Nadačního fondu 414</strong></p>
                    ";
                    send_email($user_email_to_assign, $subject, $body);
                }
            }
        } catch (PDOException $e) {
            $error = "Chyba databáze: " . $e->getMessage();
            error_log("DB Error: " . $e->getMessage());
        }
    }
}

// === EXPORT DO CSV ===
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    try {
        $stmt = $pdo->query("SELECT * FROM investicni_listy ORDER BY id");
        $bonds = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=investicni_listy_' . date('Y-m-d') . '.csv');

        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM

        fputcsv($output, ['ID', 'Název', 'Popis', 'Stav', 'Přiřazen e-mail', 'Datum přiřazení'], ';');

        foreach ($bonds as $bond) {
            fputcsv($output, [
                $bond['id'] ?? '',
                $bond['title'] ?? '',
                $bond['description'] ?? '',
                ($bond['prirazen'] ?? false) ? 'Přiřazen' : 'Volný',
                $bond['prirazen_email'] ?? '',
                $bond['prirazen_datum'] ?? ''
            ], ';');
        }

        fclose($output);
        exit;
    } catch (PDOException $e) {
        die("Chyba exportu: " . $e->getMessage());
    }
}

// === NAČTENÍ DAT PRO ZOBRAZENÍ ===
try {
    $bonds = $pdo->query("SELECT * FROM investicni_listy ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $approved_users = $pdo->query("SELECT * FROM uzivatele WHERE schvalen = 1 ORDER BY jmeno")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Chyba načtení dat: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Investiční listy — Nadační fond 414</title>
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
        .actions {
            margin: 20px 0;
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-export {
            background: #3498db;
            color: white;
        }
        .btn-export:hover {
            background: #2980b9;
        }
        .search {
            flex: 1;
            padding: 8px 12px;
            border: 1px solid #333;
            border-radius: 4px;
            background: #1e1e1e;
            color: #e0e0e0;
            font-size: 14px;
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
            letter-spacing: 0.5px;
        }
        td {
            font-size: 14px;
            color: #cccccc;
        }
        tr:hover {
            background-color: #2d2d2d;
        }
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }
        .badge-free {
            background: #2ecc71;
            color: white;
        }
        .badge-assigned {
            background: #e74c3c;
            color: white;
        }
        select {
            padding: 6px;
            background: #1e1e1e;
            border: 1px solid #333;
            color: #e0e0e0;
            border-radius: 4px;
            font-size: 13px;
            margin-right: 10px;
        }
        .form-inline {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn-assign {
            background: #2ecc71;
            color: white;
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 500;
        }
        .btn-assign:hover {
            background: #27ae60;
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
    </style>
    <script>
        function filterTable() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase();
            const table = document.querySelector('table');
            const rows = table.querySelectorAll('tbody tr');

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        }
    </script>
</head>
<body>

    <h1>Investiční listy</h1>

    <?php if ($message): ?>
        <div class="message"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="actions">
        <input type="text" id="searchInput" class="search" placeholder="🔍 Vyhledat v investičních listech..." onkeyup="filterTable()">
        <a href="?export=csv" class="btn btn-export">📤 Export (CSV)</a>
    </div>

    <?php if (empty($bonds)): ?>
        <p>📭 Momentálně nemáte žádné investiční listy.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Název</th>
                    <th>Popis</th>
                    <th>Stav</th>
                    <th>Akce</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bonds as $bond): ?>
                    <tr>
                        <td><?= htmlspecialchars($bond['id'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($bond['title'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($bond['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <?php if (!empty($bond['prirazen'])): ?>
                                <span class="badge badge-assigned">Přiřazen</span>
                            <?php else: ?>
                                <span class="badge badge-free">Volný</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (empty($bond['prirazen'])): ?>
                                <form method="post" class="form-inline">
                                    <input type="hidden" name="bond_id" value="<?= htmlspecialchars($bond['id'], ENT_QUOTES, 'UTF-8') ?>">
                                    <select name="user_email" required>
                                        <option value="">Vyberte srdcaře</option>
                                        <?php foreach ($approved_users as $user): ?>
                                            <option value="<?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars($user['jmeno'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" name="assign_bond" class="btn-assign">Přiřadit</button>
                                </form>
                            <?php else: ?>
                                <span style="color: #aaa; font-style: italic;">
                                    <?= htmlspecialchars($bond['prirazen_email'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

</body>
</html>