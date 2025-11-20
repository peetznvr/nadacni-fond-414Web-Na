<?php
require $_SERVER['DOCUMENT_ROOT'] . '/config/auth_check.php';

if ($current_user['level'] < 10) {
    header('Location: /profil/index.php');
    exit;
}

$message = '';

// Ruční spuštění importu
if (isset($_GET['import_users']) && $_GET['import_users'] === 'now') {
    $stmt_check = $pdo->prepare("SELECT 1 FROM crm WHERE zdroj = 'kopie_uzivatele' LIMIT 1");
    $stmt_check->execute();
    if ($stmt_check->fetch()) {
        $message = '<div class="alert alert-warning">Uživatelé již byli načteni do CRM.</div>';
    } else {
        // Načteme všechny schválené uživatele
        $stmt_ins = $pdo->prepare("
            INSERT INTO crm (typ, jmeno, email, telefon, poznamka, zdroj, uzivatel_id, vlastnik_id, vytvoreno)
            SELECT 'interni_uzivatel', jmeno, email, telefon,
                   CONCAT('Import z tabulky uzivatele. Level: ', level, '. Stav: ', stav),
                   'kopie_uzivatele', id, id, created_at
            FROM uzivatele
            WHERE stav = 'schvaleny' AND email IS NOT NULL AND email != ''
        ");
        $stmt_ins->execute();
        $count = $stmt_ins->rowCount();
        $message = "<div class=\"alert alert-success\">Načteno $count uživatelů do CRM.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>CRM – Seznam kontaktů</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css.css">
</head>
<body class="dark-mode">

<header>
    <div class="logo">NF414 – CRM</div>
    <div class="user-actions">
        <a href="/profil/index.php" class="btn btn-purple">Zpět na profil</a>
    </div>
</header>

<main class="main-content">
    <h2>CRM – Seznam kontaktů</h2>

    <?php if ($message): ?>
        <?= $message ?>
    <?php endif; ?>

    <a href="?import_users=now" class="btn btn-blue" onclick="return confirm('Opravdu načíst všechny schválené uživatele do CRM?')">Načíst uživatele</a>
    <a href="pridat.php" class="btn btn-purple">+ Nový kontakt</a>

    <h3>Kontakty</h3>
    <?php
    $stmt = $pdo->query("SELECT * FROM crm ORDER BY vytvoreno DESC");
    $kontakty = $stmt->fetchAll();
    ?>

    <div style="display: grid; gap: 12px; margin-top: 16px;">
    <?php foreach ($kontakty as $k): ?>
        <div class="karta" style="padding: 12px; background: #222; border-radius: 6px;">
            <h4>
                <?php if ($k['typ'] === 'firma'): ?>
                    🏢 <?= htmlspecialchars($k['firma']) ?>
                <?php elseif ($k['typ'] === 'interni_uzivatel'): ?>
                    👤 <?= htmlspecialchars($k['jmeno']) ?> <small style="color:#666">(interní)</small>
                <?php else: ?>
                    👤 <?= htmlspecialchars(trim($k['jmeno'] . ' ' . $k['prijmeni'])) ?>
                <?php endif; ?>
            </h4>
            <p>Email: <?= htmlspecialchars($k['email'] ?? '–') ?></p>
            <p>Telefon: <?= htmlspecialchars($k['telefon'] ?? '–') ?></p>
            <a href="detail.php?id=<?= $k['id'] ?>" class="btn btn-purple" style="font-size: 0.85em;">Detail</a>
        </div>
    <?php endforeach; ?>
    </div>
</main>

<footer>
    <p><a href="/moduly/system/kontakt/">Kontakt</a> | <a href="/moduly/system/gdpr.htm">GDPR</a></p>
    <p>© 2025 Nadační fond 414</p>
</footer>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const themeToggle = document.createElement('button');
    themeToggle.textContent = '☀️';
    themeToggle.className = 'toggle-theme';
    themeToggle.style.position = 'fixed';
    themeToggle.style.top = '10px';
    themeToggle.style.right = '10px';
    themeToggle.style.background = 'transparent';
    themeToggle.style.border = 'none';
    themeToggle.style.color = 'white';
    themeToggle.style.fontSize = '1.2em';
    themeToggle.style.cursor = 'pointer';
    document.body.appendChild(themeToggle);

    const savedTheme = localStorage.getItem('theme') || 'dark';
    if (savedTheme === 'light') {
        document.body.classList.remove('dark-mode');
        document.body.classList.add('light-mode');
        themeToggle.textContent = '🌙';
    }

    themeToggle.addEventListener('click', () => {
        document.body.classList.toggle('light-mode');
        document.body.classList.toggle('dark-mode');
        const isLight = document.body.classList.contains('light-mode');
        localStorage.setItem('theme', isLight ? 'light' : 'dark');
        themeToggle.textContent = isLight ? '🌙' : '☀️';
    });
});
</script>

</body>
</html>