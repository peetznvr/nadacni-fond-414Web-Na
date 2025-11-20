<?php
/*
 * ADMINISTRACE – HLAVNÍ NÁSTROJ
 * 
 * Tento soubor obsahuje:
 * 1. Původní formulář pro distribuci obsahu (emaily, SMS, atd.)
 * 2. Sekci pro správu novinek (přidávání, úprava, mazání)
 * 
 * Všechny styly jsou v externím souboru: admin.css
 */

// === ZAČÁTEK: Ověření přihlášení ===
session_start();

// Pokud uživatel není přihlášen nebo nemá platnou úroveň (1–10), ukončíme skript
if (!isset($_SESSION['level']) || $_SESSION['level'] < 1 || $_SESSION['level'] > 10) {
    die("<h2 style='color:#f44336; background:#1e1e1e; padding:15px;'>⛔ Přístup odepřen</h2>");
}
// === KONEC: Ověření přihlášení ===

// === ZAČÁTEK: Připojení k databázi a správa novinek ===
$message = '';          // Zpráva pro uživatele (úspěch/chyba)
$editData = null;       // Data pro úpravu novinky (pokud je režim úpravy)
$news = [];             // Seznam načtených novinek
$db_error = null;       // Chyba při připojení k DB

// Načteme konfigurační soubor s přihlašovacími údaji k databázi
$config = @include $_SERVER['DOCUMENT_ROOT'] . '/../config/db.php';

// Pokud konfigurace existuje a obsahuje host, pokusíme se připojit
if ($config && isset($config['host'])) {
    try {
        // Vytvoříme připojení k MySQL databázi s UTF-8 podporou
        $pdo = new PDO("mysql:host={$config['host']};dbname={$config['dbname']};charset=utf8mb4", 
                       $config['username'], 
                       $config['password']);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // === Akce: Smazání novinky ===
        if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
            $stmt = $pdo->prepare("DELETE FROM news WHERE id = ?");
            $stmt->execute([(int)$_GET['delete']]);
            $message = "<div class='alert success'>✅ Novinka byla smazána.</div>";
        }

        // === Akce: Úprava novinky – načtení dat ===
        if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
            $stmt = $pdo->prepare("SELECT * FROM news WHERE id = ?");
            $stmt->execute([(int)$_GET['edit']]);
            $editData = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$editData) {
                $message = "<div class='alert error'>❌ Novinka pro úpravu nebyla nalezena.</div>";
            }
        }

        // === Akce: Uložení novinky (nová nebo upravená) ===
        if ($_POST && isset($_POST['news_action'])) {
            if (isset($_POST['id']) && is_numeric($_POST['id'])) {
                // Úprava existující novinky
                $stmt = $pdo->prepare("UPDATE news SET titulek = ?, obsah = ? WHERE id = ?");
                $stmt->execute([$_POST['titulek'], $_POST['obsah'], $_POST['id']]);
                $message = "<div class='alert success'>✅ Novinka byla upravena.</div>";
            } else {
                // Přidání nové novinky
                $stmt = $pdo->prepare("INSERT INTO news (titulek, obsah, datum) VALUES (?, ?, NOW())");
                $stmt->execute([$_POST['titulek'], $_POST['obsah']]);
                $message = "<div class='alert success'>✅ Novinka byla přidána.</div>";
            }
        }

        // === Načtení všech novinek pro výpis ===
        $stmt = $pdo->query("SELECT * FROM news ORDER BY datum DESC");
        $news = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        // Zachycení chyby při práci s databází
        $db_error = "❌ Chyba databáze: " . htmlspecialchars($e->getMessage());
    }
} else {
    // Konfigurační soubor chybí nebo je nekompletní
    $db_error = "❌ Chybí konfigurační soubor pro databázi.";
}
// === KONEC: Připojení k databázi a správa novinek ===
?>

<!DOCTYPE html>
<html lang="cs">
<head>
  <!-- Původní meta tagy pro kompatibilitu -->
  <meta http-equiv="Content-Language" content="cs">
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
  <title>Nová stránka 1</title>
  
  <!-- Připojení externího CSS souboru s dark theme -->
  <link rel="stylesheet" href="admin.css">
</head>
<body>

<!-- 
  PŮVODNÍ FORMULÁŘ BEZE ZMĚNY
  Zachováno vše: názvy polí (C1–C20, S1, B1, B2), struktura tabulky, texty.
  Pouze upraveno kódování na UTF-8 a přidán dark theme přes CSS.
-->
<form method="POST" action="--WEBBOT-SELF--">
	<!--webbot bot="SaveResults" U-File="fpweb:///_private/form_results.csv" S-Format="TEXT/CSV" S-Label-Fields="TRUE" -->
	<p>&nbsp;</p>
	<table border="0" width="100%" id="table1">
		<tr>
			<td width="14%">CO NAČÍST</td>
			<td width="61%">
			<p align="center">NEWS - MAILER - NOVINIKY</td>
			<td width="24%">KAM ODESL|AT</td>
		</tr>
		<tr>
			<td width="14%"><input type="checkbox" name="C18" value="ON">emaily<p>
			<input type="checkbox" name="C19" value="ON">novinky z db</p>
			<p><input type="checkbox" name="C20" value="ON">udělat</td>
			<td width="61%"><textarea rows="11" name="S1" cols="53"></textarea></td>
			<td width="24%"><input type="checkbox" name="C17" value="ON">email<p><input type="checkbox" name="C1" value="ON">email</p>
			<p>
			<input type="checkbox" name="C2" value="ON">sms</p>
			<p><input type="checkbox" name="C3" value="ON">whatsup</p>
			<p><input type="checkbox" name="C4" value="ON">fb</p>
			<p><input type="checkbox" name="C5" value="ON">withet</td>
		</tr>
		<tr>
			<td colspan="3"><input type="checkbox" name="C6" value="ON">level 1
			<input type="checkbox" name="C7" value="ON">level 2
			<input type="checkbox" name="C8" value="ON">level 3
			<input type="checkbox" name="C9" value="ON">level 4
			<input type="checkbox" name="C10" value="ON">level 5
			<input type="checkbox" name="C11" value="ON">level 6
			<input type="checkbox" name="C12" value="ON">level 7
			<input type="checkbox" name="C13" value="ON">level 8
			<input type="checkbox" name="C14" value="ON">level 9
			<input type="checkbox" name="C15" value="ON">level 10
			<input type="checkbox" name="C16" value="ON">level 11</td>
		</tr>
	</table>
	<p><input type="submit" value="Odeslat" name="B1"><input type="reset" value="Obnovit" name="B2"></p>
</form>

<!-- 
  SEKCE PRO SPRÁVU NOVINEK
  Tato část umožňuje:
  - Přidávat nové novinky
  - Upravovat existující
  - Mazat novinky
-->
<div class="news-section">
  <h3>📰 Správa novinek</h3>
  
  <?php if ($db_error): ?>
    <!-- Zobrazení chyby, pokud se nepodařilo připojit k DB -->
    <div class="alert error"><?= $db_error ?></div>
  <?php else: ?>
    <!-- Zobrazení zprávy (úspěch/chyba) po akci -->
    <?= $message ?>

    <!-- Formulář pro přidání nebo úpravu novinky -->
    <div class="news-form">
      <form method="POST">
        <!-- Skrytý parametr pro rozpoznání, že jde o akci s novinkou -->
        <input type="hidden" name="news_action" value="1">
        
        <!-- Pokud upravujeme, předáme ID novinky -->
        <?php if ($editData): ?>
          <input type="hidden" name="id" value="<?= htmlspecialchars($editData['id']) ?>">
        <?php endif; ?>

        <label>Titulek:</label>
        <input type="text" name="titulek" 
               value="<?= $editData ? htmlspecialchars($editData['titulek']) : '' ?>" 
               required>

        <label>Obsah:</label>
        <textarea name="obsah" required><?= $editData ? htmlspecialchars($editData['obsah']) : '' ?></textarea>

        <button type="submit">
          <?= $editData ? 'Uložit změny' : 'Přidat novinku' ?>
        </button>
        
        <!-- Odkaz pro zrušení úpravy -->
        <?php if ($editData): ?>
          <a href="?" style="color:var(--text-muted); text-decoration:none; margin-left:10px;">Zrušit úpravu</a>
        <?php endif; ?>
      </form>
    </div>

    <!-- Výpis všech novinek -->
    <h4>Seznam novinek:</h4>
    <?php if (empty($news)): ?>
      <p style="color:var(--text-muted);">Žádné novinky nejsou k dispozici.</p>
    <?php else: ?>
      <?php foreach ($news as $n): ?>
        <div class="news-item">
          <strong><?= htmlspecialchars($n['titulek']) ?></strong> 
          <small>(<?= htmlspecialchars($n['datum']) ?>)</small>
          <div style="margin:6px 0;"><?= nl2br(htmlspecialchars($n['obsah'])) ?></div>
          <div class="news-actions">
            <a href="?edit=<?= $n['id'] ?>">✏️ Upravit</a>
            <a href="?delete=<?= $n['id'] ?>" class="delete" onclick="return confirm('Opravdu chcete smazat tuto novinku?');">🗑️ Smazat</a>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  <?php endif; ?>
</div>

</body>
</html>