<?php
if (!isset($current_user) || !isset($current_user['level'])) {
    return;
}
$userLevel = (int)$current_user['level'];
$thisLevel = (int)ltrim(basename(__DIR__), 'level_');

// Level 11+ má speciální pravidlo
if ($thisLevel === 11 && $userLevel < 11) return;
if ($thisLevel !== 11 && $userLevel < $thisLevel) return;

$items = [];

// Načti všechny položky ve složce level_XX
$dir = new DirectoryIterator(__DIR__);
foreach ($dir as $item) {
    // Zajímají nás jen složky
    if ($item->isDir() && !$item->isDot()) {
        $folderPath = $item->getPathname();
        $indexPath = $folderPath . '/index.php';
        
        // Pokud ve složce existuje index.php, přidej ji
        if (file_exists($indexPath)) {
            $folderName = $item->getFilename();
            $relUrl = str_replace($_SERVER['DOCUMENT_ROOT'], '', $indexPath);
            $displayName = ucwords(str_replace(['_', '-'], ' ', $folderName));
            $items[] = ['url' => $relUrl, 'name' => $displayName];
        }
    }
}

if (empty($items)) return;

usort($items, fn($a, $b) => strcmp($a['name'], $b['name']));
?>

<div class="level-section" data-level="<?= str_pad($thisLevel, 2, '0', STR_PAD_LEFT) ?>">
    <h4>Level <?= $thisLevel === 0 ? '0 (Úvod)' : ($thisLevel === 11 ? '11+ (Speciální)' : $thisLevel) ?></h4>
    <ul>
        <?php foreach ($items as $item): ?>
            <li><a href="<?= htmlspecialchars($item['url']) ?>"><?= htmlspecialchars($item['name']) ?></a></li>
        <?php endforeach; ?>
    </ul>
</div>