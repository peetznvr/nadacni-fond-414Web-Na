<?php
require_once __DIR__ . '/config.php';

echo "<h2>✅ Test konfigurace</h2>";

// 1. Test DB
try {
    $stmt = $pdo->query("SELECT NOW() as db_time");
    $row = $stmt->fetch();
    echo "<p>✅ Připojení k DB: OK | Čas DB: " . $row['db_time'] . "</p>";
} catch (Exception $e) {
    echo "<p>❌ Chyba DB: " . $e->getMessage() . "</p>";
}

// 2. Test cesty k docs_man
if (is_dir(DOCS_MAN_PATH)) {
    echo "<p>✅ Adresář docs_man existuje: " . DOCS_MAN_PATH . "</p>";
    $files = scandir(DOCS_MAN_PATH);
    echo "<p>📄 Počet souborů: " . count(array_filter($files, fn($f) => !in_array($f, ['.', '..']))) . "</p>";
} else {
    echo "<p>❌ Adresář docs_man neexistuje: " . DOCS_MAN_PATH . "</p>";
}

// 3. Test cesty k config/db.php
if (file_exists(CONFIG_PATH . 'db.php')) {
    echo "<p>✅ Soubor db.php nalezen: " . CONFIG_PATH . "db.php</p>";
} else {
    echo "<p>❌ Soubor db.php neexistuje!</p>";
}