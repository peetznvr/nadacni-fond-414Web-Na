<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// === AUTOMATICKÉ NASTAVENÍ PŘIHLÁŠENÉHO UŽIVATELE (pro tebe jako správce) ===
$current_user = ['level' => 10, 'name' => 'Petr'];

// === Debug ===
echo "<pre>DEBUG: current_user = ";
print_r($current_user);
echo "</pre>";

// === Kontrola přístupu ===
if (!isset($current_user) || ($current_user['level'] ?? 0) < 9) {
    echo "<p style='color:red;'>⛔ Přístup odepřen: buď nejste přihlášeni, nebo nemáte level 9+.</p>";
    exit;
}

// === Cesta k souboru ===
$file = dirname($_SERVER['DOCUMENT_ROOT']) . '/docs_man/ukoly.txt';
echo "<p style='color:blue;'>📁 Soubor: " . htmlspecialchars($file) . "</p>";

// === Načtení obsahu ===
if (!file_exists($file)) {
    echo "<p style='color:red;'>❌ Soubor neexistuje!</p>";
    $content = '';
} else {
    $content = file_get_contents($file);
}

// === Zobrazení úkolů ===
?>
<div class="profile-card" style="margin-top:20px;">
    <h4>📋 Úkoly (pouze pro čtení)</h4>
    <div style="margin-top:15px; padding:10px; background:#1a1a1a; border-radius:4px; max-height:250px; overflow-y:auto; font-family:monospace; font-size:0.9em; color:#e0e0e0;">
        <?php if (trim($content)): ?>
            <?php foreach (array_filter(explode("\n", $content)) as $line): ?>
                <div style="margin-bottom:6px; padding:5px; background:#222; border-radius:3px;">
                    <?= htmlspecialchars($line, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <em>Úkoly nejsou definovány.</em>
        <?php endif; ?>
    </div>
</div>