<?php
session_start();
if (!isset($_SESSION['level']) || $_SESSION['level'] < 1 || $_SESSION['level'] > 10) {
    die("<p style='color:#e74c3c;text-align:center;'>⛔ Přístup odepřen</p>");
}

// Načti tvůj config, který už vytvoří $pdo (a nevrací pole!)
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

try {
    $stmt = $pdo->query("SELECT titulek, obsah, DATE_FORMAT(datum, '%e. %c. %Y') AS datum FROM news ORDER BY datum DESC LIMIT 5");
    $news = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($news) > 0) {
        echo "<h2>Co je nového</h2>";
        echo "<ul>";
        foreach ($news as $item) {
            $titulek = htmlspecialchars($item['titulek'], ENT_QUOTES, 'UTF-8');
            $obsah = htmlspecialchars($item['obsah'], ENT_QUOTES, 'UTF-8');
            $datum = htmlspecialchars($item['datum'], ENT_QUOTES, 'UTF-8');
            echo "<li><strong>{$titulek}</strong> <span class='date'>{$datum}</span><br>{$obsah}</li>";
        }
        echo "</ul>";
    } else {
        echo "<p><em>Žádné novinky zatím nejsou.</em></p>";
    }

} catch (PDOException $e) {
    echo "<p style='color:red;'>❌ Chyba při načítání novinek: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . "</p>";
}