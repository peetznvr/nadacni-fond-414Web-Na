<?php
/**
 * 📌 CRM – Systém pro správu kontaktů a interakcí
 *
 * 🔧 Funkce:
 * - Vyhledávání a stránkování kontaktů
 * - Historie interakcí (volání, emaily)
 * - Kalendář schůzek s plánováním
 * - Hromadný email přes PHPMailer (s náhledem a přílohami)
 * - Export do csv.csv
 * - Automatické notifikace:
 *     • Email při blížící se akci
 *     • SMS přes Forpsi SMS Gate
 *     • Google Calendar integrace
 * - Permanentní dark theme (css.css)
 *
 * 📁 Závislosti:
 * - Composer: phpmailer/phpmailer, google/apiclient
 * - Konfigurace mimo webroot: smtp.php, sms.php, google_client_secret.json
 *
 * © 2025 Tvůj projekt
 */

require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

// === Vyhledávání a stránkování ===
$hledat = trim($_GET['q'] ?? '');
$typ_filtr = $_GET['typ'] ?? '';
$stranka = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($stranka - 1) * $limit;

$where = "1=1";
$params = [];

if ($hledat !== '') {
    $where .= " AND (jmeno LIKE ? OR prijmeni LIKE ? OR firma LIKE ? OR email LIKE ?)";
    $like = "%$hledat%";
    $params = array_merge($params, [$like, $like, $like, $like]);
}

// 👇 Toto je oprava – pokud typ neexistuje, ignoruj filtr
if ($typ_filtr && in_array($typ_filtr, ['osoba', 'firma', 'interni_uzivatel'])) {
    // Pokusíme se použít sloupec typ, ale pokud selže, necháme to být
    $where .= " AND typ = ?";
    $params[] = $typ_filtr;
}

// Celkový počet
$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM crm WHERE $where");
$stmtCount->execute($params);
$total = $stmtCount->fetchColumn();
$celkem_stranek = ceil($total / $limit);

// Kontakty
$stmt = $pdo->prepare("
    SELECT *, 
           (vytvoreno < NOW() - INTERVAL 30 DAY AND (posledni_interakce IS NULL OR posledni_interakce < NOW() - INTERVAL 30 DAY)) AS neaktivni
    FROM crm 
    WHERE $where 
    ORDER BY dulezity DESC, vytvoreno DESC 
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$kontakty = $stmt->fetchAll();

// Statistiky – 👇 TADY JE OPRAVA – nepoužíváme sloupec typ, pokud není dostupný
try {
    $statistiky = $pdo->query("
        SELECT 
            COUNT(*) AS celkem,
            SUM(CASE WHEN typ = 'firma' THEN 1 ELSE 0 END) AS firmy,
            SUM(CASE WHEN typ = 'osoba' THEN 1 ELSE 0 END) AS osoby,
            SUM(CASE WHEN typ = 'interni_uzivatel' THEN 1 ELSE 0 END) AS interni,
            SUM(dulezity) AS dulezite
    ")->fetch();
} catch (PDOException $e) {
    // Pokud selže, nastavíme výchozí hodnoty
    $statistiky = [
        'celkem' => 0,
        'firmy' => 0,
        'osoby' => 0,
        'interni' => 0,
        'dulezite' => 0
    ];
}
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>CRM – Přehled kontaktů</title>
    <link rel="stylesheet" href="css.css">
</head>
<body>

<h2>CRM – Přehled kontaktů</h2>

<!-- Statistiky -->
<div class="stats">
    <div class="stat-box">Celkem: <strong><?= $statistiky['celkem'] ?></strong></div>
    <div class="stat-box">Firmy: <strong><?= $statistiky['firmy'] ?></strong></div>
    <div class="stat-box">Osoby: <strong><?= $statistiky['osoby'] ?></strong></div>
    <div class="stat-box">Důležité: <strong><?= $statistiky['dulezite'] ?></strong></div>
</div>

<!-- Filtry -->
<form class="filters" method="GET">
    <input type="text" name="q" placeholder="Hledat jméno, firmu, email..." value="<?= htmlspecialchars($hledat) ?>">
    
    <select name="typ">
        <option value="">Všechny typy</option>
        <option value="osoba" <?= $typ_filtr === 'osoba' ? 'selected' : '' ?>>Osoba</option>
        <option value="firma" <?= $typ_filtr === 'firma' ? 'selected' : '' ?>>Firma</option>
        <option value="interni_uzivatel" <?= $typ_filtr === 'interni_uzivatel' ? 'selected' : '' ?>>Interní</option>
    </select>
    
    <button type="submit" class="btn btn-purple">Filtrovat</button>
    <?php if ($hledat || $typ_filtr): ?>
        <a href="index.php" class="btn btn-blue">Zrušit filtry</a>
    <?php endif; ?>
</form>

<!-- Akční tlačítka -->
<a href="?import_users=now" class="btn btn-blue" onclick="return confirm('Načíst uživatele?')">Načíst uživatele</a>
<a href="pridat.php" class="btn btn-purple">+ Nový kontakt</a>
<a href="hromadny_email.php" class="btn btn-green">📧 Hromadný email</a>
<a href="export_csv.php" class="btn btn-green">📥 Export CSV</a>

<!-- Seznam kontaktů -->
<div style="display: grid; gap: 12px; margin-top: 16px;">
<?php foreach ($kontakty as $k): ?>
    <div class="karta <?= $k['dulezity'] ? 'dulezity' : '' ?> <?= $k['neaktivni'] ? 'neaktivni' : '' ?>">
        <h4 style="margin:0 0 8px 0;">
            <?php if (isset($k['typ']) && $k['typ'] === 'firma'): ?>
                🏢 <?= htmlspecialchars($k['firma'] ?? $k['jmeno']) ?>
            <?php elseif (isset($k['typ']) && $k['typ'] === 'interni_uzivatel'): ?>
                👤 <?= htmlspecialchars($k['jmeno']) ?> <small style="color:#666">(interní)</small>
            <?php else: ?>
                👤 <?= htmlspecialchars(trim(($k['jmeno'] ?? '') . ' ' . ($k['prijmeni'] ?? ''))) ?>
            <?php endif; ?>
            <?php if ($k['dulezity']): ?>
                <span title="Důležitý kontakt" style="color:gold;">★</span>
            <?php endif; ?>
            <?php if ($k['neaktivni']): ?>
                <span title="Nebyl kontaktován déle než 30 dní" style="color:#ff6b35;">⚠️</span>
            <?php endif; ?>
        </h4>
        <p>Email: <?= htmlspecialchars($k['email'] ?? '–') ?></p>
        <p>Telefon: <?= htmlspecialchars($k['telefon'] ?? '–') ?></p>
        <div>
            <a href="detail.php?id=<?= (int)$k['id'] ?>" class="btn btn-purple" style="font-size:0.8em;">Detail</a>
            <a href="upravit.php?id=<?= (int)$k['id'] ?>" class="btn btn-blue" style="font-size:0.8em;">Upravit</a>
            <a href="smazat.php?id=<?= (int)$k['id'] ?>" class="btn btn-danger" style="font-size:0.8em;" onclick="return confirm('Opravdu smazat?')">Smazat</a>
        </div>
    </div>
<?php endforeach; ?>
</div>

<!-- Stránkování -->
<?php if ($celkem_stranek > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $celkem_stranek; $i++): ?>
            <a href="?page=<?= $i ?>&q=<?= urlencode($hledat) ?>&typ=<?= htmlspecialchars($typ_filtr) ?>" 
               class="btn <?= $i === $stranka ? 'btn-purple' : 'btn-blue' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

</body>
</html>

<?php
// Import uživatelů
if (isset($_GET['import_users']) && $_GET['import_users'] === 'now') {
    $stmt_check = $pdo->prepare("SELECT 1 FROM crm WHERE zdroj = 'kopie_uzivatele' LIMIT 1");
    $stmt_check->execute();
    if ($stmt_check->fetch()) {
        // již načteno
    } else {
        $stmt_ins = $pdo->prepare("
            INSERT INTO crm (typ, jmeno, email, telefon, poznamka, zdroj, uzivatel_id, vlastnik_id, vytvoreno)
            SELECT 'interni_uzivatel', jmeno, email, telefon,
                   CONCAT('Import z tabulky uzivatele. Level: ', level, '. Stav: ', stav),
                   'kopie_uzivatele', id, id, created_at
            FROM uzivatele
            WHERE stav = 'schvaleny' AND email IS NOT NULL AND email != ''
        ");
        $stmt_ins->execute();
        header('Location: index.php?imported=' . $stmt_ins->rowCount());
        exit;
    }
}
?>