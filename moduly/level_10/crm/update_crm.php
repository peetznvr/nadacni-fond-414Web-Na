<?php
/**
 * 🛠️ Aktualizace CRM – bezpečné přidání sloupců (pro MySQL 5.7)
 */

require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

echo "<pre style='background:#1e1e1e; color:#d4d4d4; font-family:Consolas; padding:10px;'>";

// === Pomocná funkce: existuje sloupec? ===
function sloupec_existuje($pdo, $tabulka, $sloupec) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
          AND TABLE_NAME = ? 
          AND COLUMN_NAME = ?
    ");
    $stmt->execute([$tabulka, $sloupec]);
    return $stmt->fetchColumn() > 0;
}

// === Přidání sloupců do tabulky 'crm' ===
$sloupce = [
    'level' => "TINYINT(2) DEFAULT 1 AFTER typ",
    'stav'  => "VARCHAR(20) DEFAULT 'aktivni' AFTER level"
];

foreach ($sloupce as $jmeno => $definice) {
    if (!sloupec_existuje($pdo, 'crm', $jmeno)) {
        try {
            $pdo->exec("ALTER TABLE crm ADD COLUMN `$jmeno` $definice");
            echo "✅ Přidán sloupec '$jmeno'\n";
        } catch (PDOException $e) {
            echo "❌ Chyba při přidávání '$jmeno': " . $e->getMessage() . "\n";
        }
    } else {
        echo "ℹ️ Sloupec '$jmeno' již existuje\n";
    }
}

echo "\n🏁 Hotovo! Sloupce 'level' a 'stav' jsou připraveny.\n";
echo "</pre>";
?>