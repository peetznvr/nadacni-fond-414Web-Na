<?php
session_start();
if (!isset($_SESSION['level']) || $_SESSION['level'] < 1 || $_SESSION['level'] > 10) {
    die("<h2>⛔ Přístup odepřen</h2>");
}

$config = include $_SERVER['DOCUMENT_ROOT'] . '/../config/db.php';
if (!$config || !isset($config['host'])) die("❌ Chybí konfigurace.");

$message = '';

try {
    $pdo = new PDO("mysql:host={$config['host']};dbname={$config['dbname']};charset=utf8mb4", $config['username'], $config['password']);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("❌ Chyba připojení k databázi: " . htmlspecialchars($e->getMessage()));
}

// === Mazání novinky ===
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM news WHERE id = ?");
    if ($stmt->execute([$id])) {
        $message = "<div class='alert success'>✅ Novinka byla smazána.</div>";
    } else {
        $message = "<div class='alert error'>❌ Nepodařilo se smazat novinku.</div>";
    }
}

// === Úprava novinky – načtení dat ===
$editData = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM news WHERE id = ?");
    $stmt->execute([$id]);
    $editData = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$editData) {
        $message = "<div class='alert error'>❌ Novinka pro úpravu nebyla nalezena.</div>";
    }
}

// === Uložení nové nebo upravené novinky ===
if ($_POST) {
    if (isset($_POST['id']) && is_numeric($_POST['id'])) {
        $stmt = $pdo->prepare("UPDATE news SET titulek = ?, obsah = ? WHERE id = ?");
        $success = $stmt->execute([$_POST['titulek'], $_POST['obsah'], $_POST['id']]);
        $message = $success 
            ? "<div class='alert success'>✅ Novinka byla upravena.</div>" 
            : "<div class='alert error'>❌ Chyba při úpravě novinky.</div>";
    } else {
        if (isset($_POST['titulek'], $_POST['obsah'])) {
            $stmt = $pdo->prepare("INSERT INTO news (titulek, obsah, datum) VALUES (?, ?, NOW())");
            $success = $stmt->execute([$_POST['titulek'], $_POST['obsah']]);
            $message = $success 
                ? "<div class='alert success'>✅ Novinka byla úspěšně přidána.</div>" 
                : "<div class='alert error'>❌ Chyba při přidání novinky.</div>";
        }
    }
}

// === Načtení všech novinek ===
$stmt = $pdo->query("SELECT * FROM news ORDER BY datum DESC");
$news = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="cs">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Správa novinek — Admin</title>
  <style>
    :root {
      --bg: #121212;
      --card-bg: #1e1e1e;
      --text: #e0e0e0;
      --text-muted: #a0a0a0;
      --border: #333;
      --input-bg: #2a2a2a;
      --input-border: #444;
      --primary: #bb86fc; /* Purple accent (Material You inspired) */
      --success: #4caf50;
      --error: #f44336;
      --hover-bg: #2a2a2a;
    }

    * {
      box-sizing: border-box;
    }

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: var(--bg);
      color: var(--text);
      padding: 20px;
      margin: 0;
      line-height: 1.6;
    }

    h1, h2 {
      color: var(--primary);
    }

    .container {
      max-width: 900px;
      margin: 0 auto;
    }

    .form-group {
      margin-bottom: 16px;
    }

    label {
      display: block;
      margin-bottom: 6px;
      font-weight: 600;
    }

    input, textarea {
      width: 100%;
      padding: 10px 12px;
      background: var(--input-bg);
      border: 1px solid var(--input-border);
      border-radius: 6px;
      color: var(--text);
      font-size: 16px;
      transition: border-color 0.2s;
    }

    input:focus, textarea:focus {
      outline: none;
      border-color: var(--primary);
    }

    textarea {
      min-height: 150px;
      resize: vertical;
    }

    button {
      padding: 10px 20px;
      background: var(--primary);
      color: #000;
      font-weight: bold;
      border: none;
      border-radius: 6px;
      cursor: pointer;
      font-size: 16px;
      transition: background 0.2s;
    }

    button:hover {
      background: #a370db;
    }

    .cancel-link {
      display: inline-block;
      margin-left: 12px;
      color: var(--text-muted);
      text-decoration: none;
    }

    .cancel-link:hover {
      color: var(--text);
      text-decoration: underline;
    }

    .alert {
      padding: 12px;
      border-radius: 6px;
      margin-bottom: 20px;
      font-weight: 500;
    }

    .alert.success {
      background: rgba(76, 175, 80, 0.15);
      border: 1px solid var(--success);
      color: #c8e6c9;
    }

    .alert.error {
      background: rgba(244, 67, 54, 0.15);
      border: 1px solid var(--error);
      color: #ffcdd2;
    }

    .news-item {
      background: var(--card-bg);
      padding: 18px;
      margin: 16px 0;
      border-radius: 8px;
      border: 1px solid var(--border);
    }

    .news-item h3 {
      margin-top: 0;
      color: var(--text);
    }

    .news-item p {
      margin: 10px 0;
      white-space: pre-wrap;
    }

    .news-meta {
      font-size: 0.85em;
      color: var(--text-muted);
      margin-top: 12px;
    }

    .actions {
      margin-top: 12px;
    }

    .actions a {
      text-decoration: none;
      padding: 6px 10px;
      border-radius: 4px;
      margin-right: 8px;
      font-weight: 600;
      transition: background 0.2s;
    }

    .actions a.edit {
      color: #4fc3f7;
    }

    .actions a.edit:hover {
      background: rgba(79, 195, 247, 0.1);
    }

    .actions a.delete {
      color: var(--error);
    }

    .actions a.delete:hover {
      background: rgba(244, 67, 54, 0.15);
    }

    .back-link {
      display: inline-block;
      margin-top: 20px;
      color: var(--primary);
      text-decoration: none;
    }

    .back-link:hover {
      text-decoration: underline;
    }

    hr {
      border: 0;
      border-top: 1px solid var(--border);
      margin: 30px 0;
    }
  </style>
</head>
<body>
  <div class="container">

    <h1>📰 <?php echo $editData ? 'Upravit novinku' : 'Přidat novinku'; ?></h1>

    <?php if ($message) echo $message; ?>

    <form method="POST">
      <?php if ($editData): ?>
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($editData['id']); ?>">
      <?php endif; ?>

      <div class="form-group">
        <label for="titulek">Titulek:</label>
        <input type="text" name="titulek" id="titulek" value="<?php echo $editData ? htmlspecialchars($editData['titulek']) : ''; ?>" required>
      </div>

      <div class="form-group">
        <label for="obsah">Obsah:</label>
        <textarea name="obsah" id="obsah" required><?php echo $editData ? htmlspecialchars($editData['obsah']) : ''; ?></textarea>
      </div>

      <button type="submit"><?php echo $editData ? 'Uložit změny' : 'Přidat novinku'; ?></button>
      <?php if ($editData): ?>
        <a href="?" class="cancel-link">Zrušit úpravu</a>
      <?php endif; ?>
    </form>

    <hr>

    <h2>📜 Seznam novinek</h2>
    <?php if (empty($news)): ?>
      <p style="color: var(--text-muted);">Žádné novinky nejsou k dispozici.</p>
    <?php else: ?>
      <?php foreach ($news as $item): ?>
        <div class="news-item">
          <h3><?php echo htmlspecialchars($item['titulek']); ?></h3>
          <p><?php echo htmlspecialchars($item['obsah']); ?></p>
          <div class="news-meta">Datum: <?php echo htmlspecialchars($item['datum']); ?></div>
          <div class="actions">
            <a href="?edit=<?php echo $item['id']; ?>" class="edit">✏️ Upravit</a>
            <a href="?delete=<?php echo $item['id']; ?>" class="delete" onclick="return confirm('Opravdu chcete smazat tuto novinku?');">🗑️ Smazat</a>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>

    <a href="../o-nas/o-nas.php" class="back-link">← Zpět na O nás</a>

  </div>
</body>
</html>